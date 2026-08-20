<?php
/**
 * Sends an HTML fragment as a Datastar-compatible response.
 * This is NOT long polling or persistent SSE. The script runs once and exits.
 */
function sendFragment(string $html): void {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    
    echo "event: datastar-merge-fragments\n";
    echo "data: fragments " . trim($html) . "\n\n";
    
    flush();
    exit;
}

/**
 * Sends signal updates (e.g., error messages) to the Datastar store.
 */
function sendSignals(array $signals): void {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    
    echo "event: datastar-merge-signals\n";
    echo "data: signals " . json_encode($signals) . "\n\n";
    
    flush();
    exit;
}
