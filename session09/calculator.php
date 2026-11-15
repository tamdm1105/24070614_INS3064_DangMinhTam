<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 9 - Error Handling and Debugging (Robust Calculator)
 * Date:       2026-11-15
 *
 * Single-file calculator: custom exceptions + try/catch, error log, session history.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');          // users never see raw PHP errors / stack traces
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

const OPERATORS = ['+', '-', '*', '/', '%', '**'];
const LOG_FILE  = __DIR__ . '/calculator_errors.log';   // blocked from the web by .htaccess

// ---- Custom exceptions (each carries a friendly default message) ----
// Overflow uses PHP's built-in SPL OverflowException (that name is already taken, so it can't be redeclared).
class DivisionByZeroException extends Exception
{
    public function __construct(string $message = 'Cannot divide by zero. Please choose a non-zero second number.')
    {
        parent::__construct($message);
    }
}

class InvalidOperatorException extends Exception
{
    public function __construct(string $message = 'Unsupported operator. Choose one of: + - * / % **')
    {
        parent::__construct($message);
    }
}

class InvalidInputException extends Exception
{
    public function __construct(string $message = 'Please enter valid numbers in both fields.')
    {
        parent::__construct($message);
    }
}

/** Validates one raw field and returns it as int|float. */
function parseNumber(string $raw, string $label): int|float
{
    if ($raw === '' || !is_numeric($raw)) {
        throw new InvalidInputException("\"$label\" must be a number (you entered: \"$raw\").");
    }
    return 0 + $raw;
}

/** Performs the calculation; throws on every error case. */
function calculate(int|float $a, string $op, int|float $b): int|float
{
    if (!in_array($op, OPERATORS, true)) {
        throw new InvalidOperatorException();
    }
    if (in_array($op, ['/', '%'], true) && $b == 0) {
        throw $op === '%' ? new DivisionByZeroException('Cannot take a remainder (%) by zero.') : new DivisionByZeroException();
    }
    if ($op === '**' && $a == 0 && $b < 0) {
        throw new DivisionByZeroException('0 raised to a negative power means dividing by zero.');
    }
    $result = match ($op) {
        '+'  => $a + $b,
        '-'  => $a - $b,
        '*'  => $a * $b,
        '/'  => $a / $b,
        '%'  => fmod($a, $b),
        '**' => $a ** $b,
    };
    if (is_float($result) && (is_infinite($result) || is_nan($result))) {
        throw new OverflowException('The result is too large or not a real number (overflow).');
    }
    return $result;
}

/** Appends one line to the error log; returns false if the log is not writable. */
function logError(Throwable $e, string $input): bool
{
    $clean = static fn(string $s): string => str_replace(["\r", "\n"], ' ', $s);  // no log-line injection
    $line  = sprintf("[%s] %s: %s | Input: \"%s\" | IP: %s\n", date('Y-m-d H:i:s'), get_class($e),
        $clean($e->getMessage()), $clean($input), $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $target = file_exists(LOG_FILE) ? LOG_FILE : __DIR__;
    return is_writable($target) && file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX) !== false;
}

function formatResult(int|float $result, string $op): string
{
    $result = $result == 0 ? 0 : $result;            // avoid showing "-0"
    if ($op === '/') {
        return number_format($result, 4, '.', '');
    }
    return is_int($result) ? (string) $result : sprintf('%.12G', $result);   // 12 significant digits
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// ---- Request handling ----
$_SESSION['history'] ??= [];
$a = $b = '';
$op = '+';
$messages = [];   // each: [type => success|error|warning, text]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a  = trim((string) filter_input(INPUT_POST, 'a', FILTER_UNSAFE_RAW));
    $b  = trim((string) filter_input(INPUT_POST, 'b', FILTER_UNSAFE_RAW));
    $op = (string) filter_input(INPUT_POST, 'op', FILTER_UNSAFE_RAW);

    if (filter_input(INPUT_POST, 'action', FILTER_UNSAFE_RAW) === 'clear') {
        $_SESSION['history'] = [];
        $messages[] = ['success', 'History cleared.'];
    } else {
        $input = "$a $op $b";
        try {
            $result = calculate(parseNumber($a, 'First number'), $op, parseNumber($b, 'Second number'));
            $shown  = formatResult($result, $op);
            $messages[] = ['success', "$input = $shown"];
            $_SESSION['history'][] = ['expression' => $input, 'result' => $shown, 'timestamp' => date('Y-m-d H:i:s')];
        } catch (InvalidInputException | InvalidOperatorException $ex) {
            $messages[] = ['warning', $ex->getMessage()];
        } catch (DivisionByZeroException | OverflowException $ex) {
            $messages[] = ['error', $ex->getMessage()];
        } catch (Throwable $ex) {   // anything unexpected: generic, friendly message
            $messages[] = ['error', 'Something went wrong. Please check your input and try again.'];
        }
        if (isset($ex) && !logError($ex, $input)) {   // $ex exists only when one of the catches ran
            $messages[] = ['warning', 'Note: the error could not be written to the log file.'];
        }
    }
}
$history = array_reverse($_SESSION['history']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Robust Calculator</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: system-ui, Arial, sans-serif; background: #f2f4f8; color: #222; margin: 0; padding: 24px 16px; }
    .card { max-width: 640px; margin: 0 auto 20px; background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    h1 { margin: 0 0 16px; font-size: 1.5rem; }
    form { display: flex; flex-wrap: wrap; gap: 8px; }
    input, select, button { font-size: 1rem; padding: 10px; border: 1px solid #c8ccd4; border-radius: 6px; }
    input { flex: 1 1 140px; min-width: 0; }
    button { cursor: pointer; border: 0; color: #fff; background: #2563eb; }
    button.secondary { background: #6b7280; }
    .msg { padding: 12px 14px; border-radius: 6px; margin-top: 14px; border-left: 5px solid; }
    .success { background: #e7f7ec; border-color: #16a34a; color: #14532d; }
    .error   { background: #fdeaea; border-color: #dc2626; color: #7f1d1d; }
    .warning { background: #fff8e1; border-color: #d97706; color: #78350f; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e5e7eb; }
    th { background: #f8fafc; }
    .empty { color: #6b7280; }
</style>
</head>
<body>
<div class="card">
    <h1>Robust Calculator</h1>
    <form method="post" action="<?= e($_SERVER['PHP_SELF']) ?>">
        <input type="text" name="a" inputmode="decimal" placeholder="First number" value="<?= e($a) ?>" aria-label="First number">
        <select name="op" aria-label="Operator">
            <?php foreach (OPERATORS as $o): ?>
                <option value="<?= e($o) ?>"<?= $o === $op ? ' selected' : '' ?>><?= e($o) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="b" inputmode="decimal" placeholder="Second number" value="<?= e($b) ?>" aria-label="Second number">
        <button type="submit" name="action" value="calculate">Calculate</button>
        <button type="submit" name="action" value="clear" class="secondary">Clear History</button>
    </form>
    <?php foreach ($messages as [$type, $text]): ?>
        <div class="msg <?= $type ?>"><?= e($text) ?></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>History</h2>
    <?php if ($history === []): ?>
        <p class="empty">No calculations yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Expression</th><th>Result</th><th>Time</th></tr>
            <?php foreach ($history as $row): ?>
                <tr><td><?= e($row['expression']) ?></td><td><?= e($row['result']) ?></td><td><?= e($row['timestamp']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
