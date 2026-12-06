"""Shared test harness for the PHP-only homework (no database): one folder served by PHP 8.3 + Apache.

The folder is mounted read-only at /var/www/html/INS3064/<folder>/ (the XAMPP URL layout), .htaccess is
enabled and every PHP warning/notice goes to /tmp/php-errors.log so a test can assert there were none.
"""
import os
import time
import urllib.error
import urllib.request

from php_mysql_stack import Client, docker

IMAGE = "php:8.3-apache"


class PhpServer:
    def __init__(self, name, app_dir, port):
        self.container = f"ins3064-{name}-php"
        self.app_dir = os.path.abspath(app_dir)
        self.folder = os.path.basename(self.app_dir)
        self.port = port
        self.base = f"http://127.0.0.1:{port}/INS3064/{self.folder}/"

    def start(self, first_page):
        docker("rm", "-f", self.container)
        run = docker("run", "-d", "--name", self.container, "-p", f"127.0.0.1:{self.port}:80",
                     "-v", f"{self.app_dir}:/var/www/html/INS3064/{self.folder}:ro", IMAGE)
        assert run.returncode == 0, run.stderr
        docker("exec", self.container, "sh", "-c",
               "sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && "
               "printf 'log_errors=On\\nerror_log=/tmp/php-errors.log\\n' > /usr/local/etc/php/conf.d/zz-test.ini && "
               "apache2ctl graceful")
        for _ in range(100):
            try:
                urllib.request.urlopen(self.base + first_page, timeout=1)
                return
            except (urllib.error.URLError, ConnectionError):
                time.sleep(0.2)
        raise AssertionError("PHP server did not start")

    def stop(self):
        docker("rm", "-f", self.container)

    def php_errors(self):
        return docker("exec", self.container, "sh", "-c", "cat /tmp/php-errors.log 2>/dev/null").stdout

    def client(self, follow=True):
        return Client(self.base, follow)
