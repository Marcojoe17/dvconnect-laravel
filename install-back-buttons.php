<?php
// Run from dvconnect-app beside artisan: php install-back-buttons.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this update from Command Prompt.'); }
$root = getcwd();
if (! is_file($root.'/artisan') || ! is_dir($root.'/resources/views/admin')) {
    fwrite(STDERR, "Put this file beside artisan and run it from your existing DVConnect app folder.\n"); exit(1);
}
$mapping = json_decode(base64_decode('W3sicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvYWRtaW4vcm9vbXMvZm9ybS5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4ucm9vbXMuaW5kZXgnKSIsICJsYWJlbCI6ICJCYWNrIHRvIFJvb20gTWFuYWdlbWVudCJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3Jvb21zL3Nob3cuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLnJvb21zLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBSb29tIE1hbmFnZW1lbnQifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi90ZW5hbnRzL2Zvcm0uYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLnRlbmFudHMuaW5kZXgnKSIsICJsYWJlbCI6ICJCYWNrIHRvIFRlbmFudCBNYW5hZ2VtZW50In0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvYWRtaW4vdGVuYW50cy9zaG93LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi50ZW5hbnRzLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBUZW5hbnQgTWFuYWdlbWVudCJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3RlbmFudHMvYXNzaWduLmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi50ZW5hbnRzLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBUZW5hbnQgTWFuYWdlbWVudCJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3BheW1lbnRzL2JpbGwtZm9ybS5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4ucGF5bWVudHMuaW5kZXgnKSIsICJsYWJlbCI6ICJCYWNrIHRvIFJlbnRhbCBQYXltZW50cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3BheW1lbnRzL3JlY29yZC5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4ucGF5bWVudHMuaW5kZXgnKSIsICJsYWJlbCI6ICJCYWNrIHRvIFJlbnRhbCBQYXltZW50cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3BheW1lbnRzL2JpbGwuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLnBheW1lbnRzLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBSZW50YWwgUGF5bWVudHMifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi9wYXltZW50cy9oaXN0b3J5LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5wYXltZW50cy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gUmVudGFsIFBheW1lbnRzIn0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvYWRtaW4vcGF5bWVudHMvdHJhbnNhY3Rpb25zLmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5wYXltZW50cy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gUmVudGFsIFBheW1lbnRzIn0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvYWRtaW4vYXBwbGljYXRpb25zL3Nob3cuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLmFwcGxpY2F0aW9ucy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gUmVudGFsIEFwcGxpY2F0aW9ucyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL21haW50ZW5hbmNlL3Nob3cuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLm1haW50ZW5hbmNlLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBNYWludGVuYW5jZSJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL2Fubm91bmNlbWVudHMvZm9ybS5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4uYW5ub3VuY2VtZW50cy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gQW5ub3VuY2VtZW50cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL2Fubm91bmNlbWVudHMvc2hvdy5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4uYW5ub3VuY2VtZW50cy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gQW5ub3VuY2VtZW50cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL2V4cGVuc2VzL2Zvcm0uYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLmV4cGVuc2VzLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBVdGlsaXRpZXMgJiBFeHBlbnNlcyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL2lucXVpcmllcy9zaG93LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5pbnF1aXJpZXMuaW5kZXgnKSIsICJsYWJlbCI6ICJCYWNrIHRvIElucXVpcmllcyAmIE1lc3NhZ2VzIn0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvdGVuYW50L3BheW1lbnRzL3Nob3cuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ3RlbmFudC5wYXltZW50cy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gUmVudGFsIFBheW1lbnRzIn0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvdGVuYW50L21haW50ZW5hbmNlL3Nob3cuYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ3RlbmFudC5tYWludGVuYW5jZS5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gTWFpbnRlbmFuY2UgUmVxdWVzdHMifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9yb29tcy9zaG93LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdyb29tcy5pbmRleCcpIiwgImxhYmVsIjogIkJhY2sgdG8gUm9vbXMifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi90ZW5hbnRzL3Jvb20uYmxhZGUucGhwIiwgImhyZWYiOiAicm91dGUoJ2FkbWluLnJvb21zLmluZGV4JykiLCAibGFiZWwiOiAiQmFjayB0byBSb29tIE1hbmFnZW1lbnQifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi9wYXltZW50cy9zaG93LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5wYXltZW50cy5vbmxpbmUnKSIsICJsYWJlbCI6ICJCYWNrIHRvIFBheW1lbnQgVHJhbnNhY3Rpb25zIn0sIHsicGF0aCI6ICJyZXNvdXJjZXMvdmlld3MvdGVuYW50L3BheW1lbnRzL21ldGhvZC5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgndGVuYW50LnBheW1lbnRzLnNob3cnLCAkYmlsbCkiLCAibGFiZWwiOiAiQmFjayB0byBQYXltZW50IERldGFpbHMifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy90ZW5hbnQvcGF5bWVudHMvY3JlYXRlLmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCd0ZW5hbnQucGF5bWVudHMubWV0aG9kJywgJGJpbGwpIiwgImxhYmVsIjogIkJhY2sgdG8gUGF5bWVudCBNZXRob2QifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi9yZXBvcnRzL3JlbnRhbC5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4ucmVwb3J0cy5pbmRleCcsIFsneWVhcicgPT4gJHllYXJdKSIsICJsYWJlbCI6ICJCYWNrIHRvIFJlcG9ydHMifSwgeyJwYXRoIjogInJlc291cmNlcy92aWV3cy9hZG1pbi9yZXBvcnRzL2V4cGVuc2VzLmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5yZXBvcnRzLmluZGV4JywgWyd5ZWFyJyA9PiAkeWVhcl0pIiwgImxhYmVsIjogIkJhY2sgdG8gUmVwb3J0cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3JlcG9ydHMvb2NjdXBhbmN5LmJsYWRlLnBocCIsICJocmVmIjogInJvdXRlKCdhZG1pbi5yZXBvcnRzLmluZGV4JywgWyd5ZWFyJyA9PiAkeWVhcl0pIiwgImxhYmVsIjogIkJhY2sgdG8gUmVwb3J0cyJ9LCB7InBhdGgiOiAicmVzb3VyY2VzL3ZpZXdzL2FkbWluL3JlcG9ydHMvb3ZlcmR1ZS5ibGFkZS5waHAiLCAiaHJlZiI6ICJyb3V0ZSgnYWRtaW4ucmVwb3J0cy5pbmRleCcsIFsneWVhcicgPT4gJHllYXJdKSIsICJsYWJlbCI6ICJCYWNrIHRvIFJlcG9ydHMifV0='), true, 512, JSON_THROW_ON_ERROR);
$files = ['resources/views/components/back-button.blade.php' => base64_decode('PGRpdiBjbGFzcz0icGFnZS1iYWNrLXJvdyIgc3R5bGU9InBhZGRpbmctdG9wOjEycHg7bWFyZ2luLWJvdHRvbToyMHB4O3RleHQtYWxpZ246bGVmdDsiPgogICAgPGEgY2xhc3M9ImJ0biBidG4tb3V0bGluZSBwYWdlLWJhY2stYnV0dG9uIiBkYXRhLWJhY2stYnV0dG9uIGhyZWY9Int7ICRocmVmIH19IiBzdHlsZT0iZGlzcGxheTppbmxpbmUtZmxleDthbGlnbi1pdGVtczpjZW50ZXI7Z2FwOjhweDttaW4taGVpZ2h0OjQwcHg7Ij4KICAgICAgICA8c3ZnIHdpZHRoPSIxNyIgaGVpZ2h0PSIxNyIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIxLjgiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIgYXJpYS1oaWRkZW49InRydWUiIGZvY3VzYWJsZT0iZmFsc2UiIHN0eWxlPSJmbGV4OjAgMCBhdXRvOyI+PHBhdGggZD0iTTIwIDEySDRtNyA3LTctNyA3LTciLz48L3N2Zz4KICAgICAgICA8c3Bhbj57eyAkbGFiZWwgPz8gJ0JhY2snIH19PC9zcGFuPgogICAgPC9hPgo8L2Rpdj4K')];
$pattern = <<<'PATTERN'
~<a\b(?=[^>]*\bclass=(["'])[^"']*\b(?:tenant-back|back)\b[^"']*\1)[^>]*>.*?</a>~s
PATTERN;
$updated = 0;
$already = 0;
$missing = [];
foreach ($mapping as $entry) {
    $relative = $entry['path'];
    $target = $root.'/'.$relative;
    if (! is_file($target)) { $missing[] = $relative; continue; }
    $original = file_get_contents($target);
    if ($original === false) { fwrite(STDERR, "Could not read $relative. Nothing changed.\n"); exit(1); }
    if (str_contains($original, "@include('components.back-button'") || str_contains($original, '@include("components.back-button"')) { $already++; continue; }
    $include = "@include('components.back-button', ['href' => ".$entry['href'].", 'label' => ".var_export($entry['label'], true)."])";
    $text = preg_replace_callback($pattern, static fn () => $include."\n", $original, 1, $count);
    if ($text === null) { fwrite(STDERR, "Could not prepare $relative. Nothing changed.\n"); exit(1); }
    if ($count === 0) {
        $text = preg_replace_callback('~@section\(\s*([\'"])content\1\s*\)~', static fn ($match) => $match[0]."\n".$include, $original, 1, $count);
        if ($text === null || $count === 0) { $missing[] = $relative.' (content section not found)'; continue; }
    }
    $files[$relative] = $text;
    $updated++;
}
$backup = $root.'/storage/app/private/back-button-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
if (! mkdir($backup, 0700, true) && ! is_dir($backup)) { fwrite(STDERR, "Cannot create a backup. Nothing changed.\n"); exit(1); }
$existing = [];
foreach ($files as $relative => $text) {
    $existing[$relative] = is_file($root.'/'.$relative);
    if ($existing[$relative]) {
        if (! is_dir(dirname($backup.'/'.$relative))) { mkdir(dirname($backup.'/'.$relative), 0700, true); }
        if (! copy($root.'/'.$relative, $backup.'/'.$relative)) { fwrite(STDERR, "Backup failed. Nothing changed.\n"); exit(1); }
    }
}
$touched = [];
try {
    foreach ($files as $relative => $text) {
        $target = $root.'/'.$relative;
        if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true)) { throw new RuntimeException('Cannot create folder for '.$relative); }
        $touched[] = $relative;
        if (file_put_contents($target, $text, LOCK_EX) !== strlen($text)) { throw new RuntimeException('Cannot update '.$relative); }
    }
} catch (Throwable $error) {
    foreach ($touched as $relative) {
        if ($existing[$relative]) { copy($backup.'/'.$relative, $root.'/'.$relative); }
        else { @unlink($root.'/'.$relative); }
    }
    fwrite(STDERR, "Original templates restored. ".$error->getMessage()."\n"); exit(1);
}
passthru(escapeshellarg(PHP_BINARY).' artisan view:clear', $code);
if ($code !== 0) { fwrite(STDERR, "Buttons installed, but clearing the view cache failed. Read the error above.\n"); exit($code); }
echo "Back buttons installed: $updated page(s) updated; $already already updated.\n";
if ($missing) { echo "Pages not found in this installation: ".implode(', ', $missing)."\n"; }
echo "Existing page content was preserved. No accounts or database records changed.\n";
echo "Original templates: $backup\nRefresh your browser with Ctrl+F5.\n";
