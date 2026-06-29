<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

class ChatWebSocketServer extends Command
{
    protected $signature = 'chat:websocket {--host=} {--port=} {--poll=}';

    protected $description = 'Run a lightweight WebSocket server for GençTek Atlas chat.';

    private array $clients = [];

    private int $nextClientId = 1;

    public function handle(): int
    {
        $host = (string) ($this->option('host') ?: env('CHAT_WEBSOCKET_HOST', '127.0.0.1'));
        $port = (int) ($this->option('port') ?: env('CHAT_WEBSOCKET_PORT', 6001));
        $pollSeconds = max(1, (int) ($this->option('poll') ?: env('CHAT_WEBSOCKET_POLL_SECONDS', 1)));
        $server = @stream_socket_server("tcp://{$host}:{$port}", $errno, $errstr);

        if (! $server) {
            $this->error("WebSocket sunucusu başlatılamadı: {$errstr} ({$errno})");

            return self::FAILURE;
        }

        stream_set_blocking($server, false);
        $this->info("GençTek Atlas chat WebSocket: ws://{$host}:{$port}");
        $lastPoll = time();

        while (true) {
            $read = [$server, ...array_column($this->clients, 'socket')];
            $write = null;
            $except = null;

            if (@stream_select($read, $write, $except, 1) === false) {
                continue;
            }

            foreach ($read as $socket) {
                if ($socket === $server) {
                    $this->acceptClient($server);

                    continue;
                }

                $this->readClient($socket);
            }

            if (time() - $lastPoll >= $pollSeconds) {
                $this->pushNewMessages();
                $lastPoll = time();
            }
        }
    }

    private function acceptClient($server): void
    {
        $socket = @stream_socket_accept($server, 0);
        if (! $socket) {
            return;
        }

        stream_set_blocking($socket, false);
        $this->clients[$this->nextClientId] = [
            'socket' => $socket,
            'handshake' => false,
            'buffer' => '',
            'user' => null,
            'conversations' => [],
        ];
        $this->nextClientId++;
    }

    private function readClient($socket): void
    {
        $clientId = $this->clientIdForSocket($socket);
        if ($clientId === null) {
            return;
        }

        $chunk = @fread($socket, 8192);
        if ($chunk === '' || $chunk === false) {
            if (feof($socket)) {
                $this->closeClient($clientId);
            }

            return;
        }

        if (! $this->clients[$clientId]['handshake']) {
            $this->clients[$clientId]['buffer'] .= $chunk;
            if (! str_contains($this->clients[$clientId]['buffer'], "\r\n\r\n")) {
                return;
            }
            $this->handshake($clientId, $this->clients[$clientId]['buffer']);

            return;
        }

        foreach ($this->decodeFrames($chunk) as $frame) {
            if ($frame['opcode'] === 8) {
                $this->closeClient($clientId);

                return;
            }
            if ($frame['opcode'] !== 1) {
                continue;
            }
            $this->handleMessage($clientId, $frame['payload']);
        }
    }

    private function handshake(int $clientId, string $request): void
    {
        preg_match('/Sec-WebSocket-Key:\s*(.+)\r/i', $request, $matches);
        $key = trim($matches[1] ?? '');

        if ($key === '') {
            $this->closeClient($clientId);

            return;
        }

        $accept = base64_encode(sha1($key.'258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
        $response = "HTTP/1.1 101 Switching Protocols\r\n"
            ."Upgrade: websocket\r\n"
            ."Connection: Upgrade\r\n"
            ."Sec-WebSocket-Accept: {$accept}\r\n\r\n";

        fwrite($this->clients[$clientId]['socket'], $response);
        $this->clients[$clientId]['handshake'] = true;
        $this->send($clientId, ['type' => 'connected']);
    }

    private function handleMessage(int $clientId, string $payload): void
    {
        $data = json_decode($payload, true);
        if (! is_array($data)) {
            $this->send($clientId, ['type' => 'error', 'message' => 'Geçersiz mesaj.']);

            return;
        }

        if (($data['type'] ?? '') !== 'subscribe') {
            return;
        }

        $user = $this->clients[$clientId]['user'] ?? $this->userFromToken((string) ($data['token'] ?? ''));
        $conversationId = (int) ($data['conversationId'] ?? 0);

        if (! $user || ! $this->userCanReadConversation($user, $conversationId)) {
            $this->send($clientId, ['type' => 'error', 'message' => 'Konuşma erişimi yok.']);

            return;
        }

        $lastMessageId = Message::query()
            ->where('conversation_id', $conversationId)
            ->max('id') ?? 0;

        $this->clients[$clientId]['user'] = $user;
        $this->clients[$clientId]['conversations'][$conversationId] = (int) $lastMessageId;
        $this->send($clientId, [
            'type' => 'subscribed',
            'conversationId' => $conversationId,
        ]);
    }

    private function pushNewMessages(): void
    {
        foreach ($this->clients as $clientId => $client) {
            foreach ($client['conversations'] as $conversationId => $lastId) {
                $messages = Message::query()
                    ->where('conversation_id', $conversationId)
                    ->where('id', '>', $lastId)
                    ->with('sender')
                    ->oldest()
                    ->get();

                foreach ($messages as $message) {
                    $this->clients[$clientId]['conversations'][$conversationId] = $message->id;
                    $this->send($clientId, [
                        'type' => 'message',
                        'conversationId' => $conversationId,
                        'message' => $message->toApiArray(),
                    ]);
                }
            }
        }
    }

    private function userFromToken(string $token): ?User
    {
        if (! str_contains($token, '|')) {
            return null;
        }

        [$id, $plainTextToken] = explode('|', $token, 2);
        $accessToken = PersonalAccessToken::find($id);

        if (! $accessToken || ! hash_equals($accessToken->token, hash('sha256', $plainTextToken))) {
            return null;
        }

        if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
            return null;
        }

        return $accessToken->tokenable instanceof User ? $accessToken->tokenable : null;
    }

    private function userCanReadConversation(User $user, int $conversationId): bool
    {
        return Conversation::query()
            ->whereKey($conversationId)
            ->whereHas('participants', fn ($q) => $q->whereKey($user->id))
            ->exists();
    }

    private function decodeFrames(string $data): array
    {
        $frames = [];
        $offset = 0;
        $length = strlen($data);

        while ($offset + 2 <= $length) {
            $first = ord($data[$offset]);
            $second = ord($data[$offset + 1]);
            $opcode = $first & 0x0F;
            $masked = ($second & 0x80) === 0x80;
            $payloadLength = $second & 0x7F;
            $offset += 2;

            if ($payloadLength === 126) {
                if ($offset + 2 > $length) {
                    break;
                }
                $payloadLength = unpack('n', substr($data, $offset, 2))[1];
                $offset += 2;
            } elseif ($payloadLength === 127) {
                if ($offset + 8 > $length) {
                    break;
                }
                $parts = unpack('Nhigh/Nlow', substr($data, $offset, 8));
                $payloadLength = $parts['high'] * 4294967296 + $parts['low'];
                $offset += 8;
            }

            $mask = '';
            if ($masked) {
                if ($offset + 4 > $length) {
                    break;
                }
                $mask = substr($data, $offset, 4);
                $offset += 4;
            }

            if ($offset + $payloadLength > $length) {
                break;
            }

            $payload = substr($data, $offset, $payloadLength);
            $offset += $payloadLength;

            if ($masked) {
                $decoded = '';
                for ($i = 0; $i < $payloadLength; $i++) {
                    $decoded .= $payload[$i] ^ $mask[$i % 4];
                }
                $payload = $decoded;
            }

            $frames[] = ['opcode' => $opcode, 'payload' => $payload];
        }

        return $frames;
    }

    private function send(int $clientId, array $payload): void
    {
        if (! isset($this->clients[$clientId])) {
            return;
        }

        @fwrite($this->clients[$clientId]['socket'], $this->encodeFrame(json_encode($payload, JSON_UNESCAPED_UNICODE)));
    }

    private function encodeFrame(string $payload): string
    {
        $length = strlen($payload);
        if ($length <= 125) {
            return chr(129).chr($length).$payload;
        }
        if ($length <= 65535) {
            return chr(129).chr(126).pack('n', $length).$payload;
        }

        $high = intdiv($length, 4294967296);
        $low = $length % 4294967296;

        return chr(129).chr(127).pack('NN', $high, $low).$payload;
    }

    private function clientIdForSocket($socket): ?int
    {
        foreach ($this->clients as $clientId => $client) {
            if ($client['socket'] === $socket) {
                return $clientId;
            }
        }

        return null;
    }

    private function closeClient(int $clientId): void
    {
        if (! isset($this->clients[$clientId])) {
            return;
        }

        @fclose($this->clients[$clientId]['socket']);
        unset($this->clients[$clientId]);
    }
}
