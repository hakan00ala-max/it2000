<?php

namespace App\Support;

/**
 * Splits a markdown document into its YAML-like front matter and body.
 * Supports the simple shapes used by our article files: `key: value`,
 * `key: "quoted value"` and a key followed by `- item` list lines.
 */
class FrontMatter
{
    /** @return array{0: array<string, string|array<int, string>>, 1: string} */
    public static function parse(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", ltrim($text, "\u{FEFF}"));
        if (! preg_match('/\A---\n(.*?)\n---[ \t]*(?:\n|\z)/s', $text, $m)) {
            return [[], $text];
        }
        $meta = [];
        $key = null;
        foreach (explode("\n", $m[1]) as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }
            if ($key !== null && preg_match('/^\s+-\s*(.*)$/', $line, $li)) {
                $meta[$key] = (array) ($meta[$key] === '' ? [] : $meta[$key]);
                $meta[$key][] = self::scalar($li[1]);

                continue;
            }
            if (preg_match('/^([A-Za-z0-9_\-]+)\s*:\s*(.*)$/', $line, $kv)) {
                $key = $kv[1];
                $meta[$key] = self::scalar($kv[2]);
            }
        }

        return [$meta, substr($text, strlen($m[0]))];
    }

    private static function scalar(string $v): string
    {
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[-1] === $v[0]) {
            $v = substr($v, 1, -1);
            $v = str_replace(['\\"', "''"], ['"', "'"], $v);
        }

        return $v;
    }
}
