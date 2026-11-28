<?php

// Local-only SMTP fixture. STDOUT reports protocol milestones and never records envelope or message data.
[, $scenario, $mode, $certPath] = $argv;
$context = stream_context_create(['ssl' => ['local_cert' => $certPath]]);
$server = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $error, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);
if ($server === false) {
    exit(1);
}

$port = substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
if ($scenario === 'refused') {
    fclose($server);
    echo "LISTENER_CLOSED\nPORT {$port}\n";
    exit;
}

echo "PORT {$port}\n";
fflush(STDOUT);
$client = stream_socket_accept($server, 5);
if ($client === false) {
    exit(2);
}

stream_set_timeout($client, 4);
if ($scenario === 'timeout') {
    // Client waits for the server greeting. The client must close before the fixture times out.
    if (fgets($client) !== false || stream_get_meta_data($client)['timed_out']) {
        exit(3);
    }
    echo "CLIENT_CLOSED_WITHOUT_GREETING\n";
    exit;
}
if ($scenario === 'close') {
    echo "CLOSED_BEFORE_GREETING\n";
    exit;
}

function negotiateFixtureTls($client): bool
{
    $encrypted = @stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER) === true;
    echo $encrypted ? "TLS_ACTIVE\n" : "TLS_REJECTED\n";
    fflush(STDOUT);

    return $encrypted;
}

$encrypted = $mode === 'implicit' && negotiateFixtureTls($client);
if ($mode === 'implicit' && ! $encrypted) {
    exit;
}

fwrite($client, "220 smtp.fixture.test ESMTP\r\n");
$readingData = false;
while (($line = fgets($client)) !== false) {
    if ($readingData) {
        if ($line !== ".\r\n") {
            continue;
        }
        $readingData = false;
        echo "DATA_RECEIVED\n";
        if ($scenario === 'ambiguous') {
            // The server took responsibility, then closed without the client seeing a 250 reply.
            exit;
        }
        echo "ACKNOWLEDGED\n";
        fwrite($client, "250 queued as TEST42\r\n");

        continue;
    }

    $command = strtoupper(strtok($line, " \r\n"));
    switch ($command) {
        case 'EHLO':
            if ($encrypted) {
                fwrite($client, "250 smtp.fixture.test\r\n");
            } elseif ($scenario === 'no-starttls') {
                echo "STARTTLS_UNAVAILABLE\n";
                fwrite($client, "250 smtp.fixture.test\r\n");
            } else {
                fwrite($client, "250-smtp.fixture.test\r\n250 STARTTLS\r\n");
            }
            break;
        case 'STARTTLS':
            fwrite($client, "220 Ready for TLS\r\n");
            $encrypted = negotiateFixtureTls($client);
            if (! $encrypted) {
                exit;
            }
            break;
        case 'MAIL':
            echo $encrypted ? "ENCRYPTED_ENVELOPE\n" : "PLAINTEXT_ENVELOPE\n";
            fwrite($client, "250 sender OK\r\n");
            break;
        case 'RCPT':
            echo "RCPT_RECEIVED\n";
            $reply = match ($scenario) {
                'temporary' => '451 transient smtp-reply-canary',
                'permanent' => '550 rejected smtp-reply-canary',
                default => '250 recipient OK',
            };
            fwrite($client, $reply."\r\n");
            break;
        case 'DATA':
            $readingData = true;
            fwrite($client, "354 end with dot\r\n");
            break;
        case 'QUIT':
            fwrite($client, "221 goodbye\r\n");
            exit;
        default:
            fwrite($client, "250 OK\r\n");
    }
}
