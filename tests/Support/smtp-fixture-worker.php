<?php

// Local-only SMTP fixture. STDOUT reports protocol milestones and never records envelope or message data.
$scenario = $argv[1];
$server = stream_socket_server('tcp://127.0.0.1:0');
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
