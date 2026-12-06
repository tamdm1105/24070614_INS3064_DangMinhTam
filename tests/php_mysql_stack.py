"""Shared test harness: a disposable MySQL 8.4 + PHP 8.3/Apache (pdo_mysql) stack and a cookie-aware HTTP client.

Used by the Homework 11+ acceptance tests. The app folder is mounted at /var/www/html/INS3064/<app>,
.htaccess is enabled (as on XAMPP) and every PHP warning/notice is written to /tmp/php-errors.log.
"""
import http.cookiejar
import os
import re
import shutil
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid

IMAGE = "ins3064-php-pdo:8.3"
DOCKERFILE = "FROM php:8.3-apache\nRUN docker-php-ext-install pdo_mysql\n"


def docker(*args, input=None):
    return subprocess.run(["docker", *args], text=True, capture_output=True, input=input)


class Stack:
    """MySQL + PHP containers on a private network. `copy=True` serves a temp copy the app may write to."""

    def __init__(self, name, app_dir, port, db_name, copy=False):
        self.net, self.db, self.web = f"ins3064-{name}-net", f"ins3064-{name}-mysql", f"ins3064-{name}-php"
        self.app_name = os.path.basename(os.path.abspath(app_dir))
        self.app_dir, self.port, self.db_name, self.copy = os.path.abspath(app_dir), port, db_name, copy
        self.base = f"http://127.0.0.1:{port}/INS3064/{self.app_name}/"
        self.tmp = None

    def start(self):
        if docker("image", "inspect", IMAGE).returncode:
            build = docker("build", "-t", IMAGE, "-", input=DOCKERFILE)
            assert build.returncode == 0, build.stderr
        self.stop()
        docker("network", "create", self.net)
        docker("run", "-d", "--name", self.db, "--network", self.net, "--tmpfs", "/var/lib/mysql",
               "-e", "MYSQL_ALLOW_EMPTY_PASSWORD=yes", "-e", "MYSQL_ROOT_HOST=%", "mysql:8.4")
        source, mode = self.app_dir, ":ro"
        if self.copy:
            self.tmp = tempfile.mkdtemp()
            source, mode = os.path.join(self.tmp, self.app_name), ""
            shutil.copytree(self.app_dir, source)
            for root, dirs, _ in os.walk(source):  # Apache (www-data) must be able to write uploads/storage
                for d in dirs:
                    os.chmod(os.path.join(root, d), 0o777)
        self.served_dir = source
        run = docker("run", "-d", "--name", self.web, "--network", self.net, "-p", f"127.0.0.1:{self.port}:80",
                     "-e", f"DB_HOST={self.db}", "-v", f"{source}:/var/www/html/INS3064/{self.app_name}{mode}", IMAGE)
        assert run.returncode == 0, run.stderr
        docker("exec", self.web, "sh", "-c",
               "sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && a2enmod -q headers && "
               "printf 'log_errors=On\\nerror_log=/tmp/php-errors.log\\n' > /usr/local/etc/php/conf.d/zz-test.ini && "
               "apache2ctl graceful")
        for _ in range(120):  # wait for the real server (the init phase runs a temporary one on port 0)
            logs = docker("logs", self.db)
            if re.search(r"ready for connections.*port: 3306", logs.stdout + logs.stderr):
                break
            time.sleep(1)

    def stop(self):
        docker("rm", "-f", self.db, self.web)
        docker("network", "rm", self.net)
        if self.tmp:
            shutil.rmtree(self.tmp, ignore_errors=True)

    def import_sql(self, path):
        with open(path, encoding="utf-8") as f:
            r = docker("exec", "-i", self.db, "mysql", "-uroot", "--default-character-set=utf8mb4", input=f.read())
        if r.returncode:
            raise AssertionError(r.stderr)

    def sql(self, query):
        r = docker("exec", "-i", self.db, "mysql", "-uroot", "-N", "--default-character-set=utf8mb4", self.db_name,
                   input=query)
        if r.returncode:
            raise AssertionError(r.stderr)
        return r.stdout.strip()

    def php_errors(self):
        return docker("exec", self.web, "sh", "-c", "cat /tmp/php-errors.log 2>/dev/null").stdout

    def client(self):
        return Client(self.base)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Client:
    """Cookie-aware HTTP client. Every call returns (status, final_url, body, headers)."""

    def __init__(self, base, follow=True):
        self.base, self.jar = base, http.cookiejar.CookieJar()
        handlers = [urllib.request.HTTPCookieProcessor(self.jar)] + ([] if follow else [NoRedirect()])
        self.opener = urllib.request.build_opener(*handlers)

    def request(self, page, data=None, headers=None, method=None):
        req = urllib.request.Request(self.base + page, data=data, headers=headers or {}, method=method)
        try:
            resp = self.opener.open(req)
        except urllib.error.HTTPError as err:
            resp = err
        return resp.status, resp.geturl(), resp.read().decode("utf-8", "replace"), resp.headers

    def get(self, page):
        return self.request(page)

    def post(self, page, fields, files=None):
        """POST form fields (urlencoded) or, when `files` is given, multipart: files = {field: (name, bytes, type)}."""
        if not files:
            return self.request(page, urllib.parse.urlencode(fields).encode())
        boundary = uuid.uuid4().hex
        parts = []
        for key, value in fields.items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
        for key, (filename, content, ctype) in files.items():
            parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{filename}"\r\n'
                         f'Content-Type: {ctype}\r\n\r\n'.encode() + content + b"\r\n")
        body = b"".join(parts) + f"--{boundary}--\r\n".encode()
        return self.request(page, body, {"Content-Type": f"multipart/form-data; boundary={boundary}"})

    def cookie(self, name):
        return next((c for c in self.jar if c.name == name), None)
