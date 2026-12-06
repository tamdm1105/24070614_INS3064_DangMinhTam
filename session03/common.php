<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 3 - Dynamic Websites and Forms (Registration & Survey)
 * Date:       2026-12-06
 *
 * Shared by register.php, survey.php and summary.php: the allowed option values (used for both the forms
 * and the server-side validation) and small output helpers. Each page still calls session_start() itself.
 */
declare(strict_types=1);

const GENDERS   = ['Male', 'Female', 'Other'];
const LANGUAGES = ['PHP', 'JavaScript', 'Python', 'Java', 'C++', 'Other'];
const LEVELS    = ['Beginner', 'Intermediate', 'Advanced'];
const INTERESTS = ['Web Development', 'Mobile Apps', 'Data Science', 'Cybersecurity', 'AI/ML', 'Game Development'];

/** Escapes text for HTML output (prevents XSS). */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Sends the browser to another page and stops (must run before any output). */
function redirect(string $page): never
{
    header('Location: ' . $page);
    exit;
}

/** Inline error message for one field, or nothing. */
function fieldError(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<span class="error">' . e($errors[$field]) . '</span>' : '';
}

/** "1 Register → 2 Survey → 3 Summary" indicator; $current is the active step. */
function steps(int $current): string
{
    $html = '<ol class="steps">';
    foreach (['Register', 'Survey', 'Summary'] as $i => $label) {
        $state = $i + 1 === $current ? 'active' : ($i + 1 < $current ? 'done' : '');
        $html .= '<li class="' . $state . '"><span>' . ($i + 1) . '</span> ' . $label . '</li>';
    }
    return $html . '</ol>';
}
