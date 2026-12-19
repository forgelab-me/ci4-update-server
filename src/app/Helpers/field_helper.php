<?php

declare(strict_types=1);

/**
 * Per-field validation messages for the admin forms.
 *
 * A controller that refuses a form calls BaseController::rejectInput(), which
 * flashes `['field' => 'message']` next to the old input. The helpers below
 * turn that into the three things the markup needs, so a view stays one line
 * per field instead of repeating the same conditional:
 *
 *     <input id="slug" name="slug"
 *            class="form-control<?= field_invalid('slug') ?>"
 *            <?= field_aria('slug', 'slug-error', 'slugHelp') ?>>
 *     <?= field_feedback('slug', 'slug-error') ?>
 *
 * The message is tied to the input with aria-describedby (and aria-invalid), so
 * a screen reader announces it when the field takes focus; the layout moves
 * focus to the first invalid field after the redirect.
 */
if (! function_exists('field_error')) {
    /** The message for $field, or null when it passed (or nothing was refused). */
    function field_error(string $field): ?string
    {
        $errors = session()->getFlashdata('field_errors');

        return is_array($errors) && isset($errors[$field]) && is_string($errors[$field])
            ? $errors[$field]
            : null;
    }
}

if (! function_exists('field_invalid')) {
    /** ' is-invalid' to append to the input's class list, or ''. */
    function field_invalid(string $field): string
    {
        return field_error($field) !== null ? ' is-invalid' : '';
    }
}

if (! function_exists('field_aria')) {
    /**
     * aria-invalid and aria-describedby for the input.
     *
     * @param string $errorId    id of the element field_feedback() prints
     * @param string $describedBy ids the input already points to (a help text)
     */
    function field_aria(string $field, string $errorId, string $describedBy = ''): string
    {
        $invalid = field_error($field) !== null;
        $ids     = trim($describedBy . ($invalid ? ' ' . $errorId : ''));

        return ($invalid ? ' aria-invalid="true"' : '')
            // htmlspecialchars, not esc(..., 'attr'): that one turns the space between ids into &#x20;.
            . ($ids !== '' ? ' aria-describedby="' . htmlspecialchars($ids, ENT_QUOTES) . '"' : '');
    }
}

if (! function_exists('field_feedback')) {
    /** The message under the input, or '' when there is none. */
    function field_feedback(string $field, string $errorId): string
    {
        $message = field_error($field);

        return $message === null
            ? ''
            : '<div class="invalid-feedback" id="' . htmlspecialchars($errorId, ENT_QUOTES) . '">' . esc($message) . '</div>';
    }
}
