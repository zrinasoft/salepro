<?php

namespace App\HtmlForm;

class Form
{
    public static function open(array $options = []): string
    {
        $action = isset($options['route'])
            ? (is_array($options['route'])
                ? "{{ route('" . $options['route'][0] . "', " . implode(',', array_slice($options['route'], 1)) . ") }}"
                : "{{ route('" . $options['route'] . "') }}")
            : '';

        $method = strtoupper($options['method'] ?? 'POST');
        $methodTag = !in_array($method, ['GET', 'POST']) ? "\n@method('$method')" : '';

        $enctype = !empty($options['files']) ? ' enctype="multipart/form-data"' : '';

        $id = isset($options['id']) ? ' id="' . $options['id'] . '"' : '';
        $class = isset($options['class']) ? ' class="' . $options['class'] . '"' : '';

        return "<form action=\"$action\" method=\"POST\"$id$class$enctype>\n@csrf$methodTag";
    }

    public static function close(): string
    {
        return "</form>";
    }
}
