<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Base model: every model shares the request's single PDO connection. */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
