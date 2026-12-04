<?php
declare(strict_types=1);

$configPath = __DIR__ . '/../config/config.php';
if (!file_exists($configPath)) {
    fwrite(STDERR, "[ERROR] Falta config/config.php.\n");
    exit(1);
}

$config = require $configPath;

$db = $config['db'] ?? [];
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    (string)($db['host'] ?? '127.0.0.1'),
    (int)($db['port'] ?? 3306),
    (string)($db['dbname'] ?? 'asesoria_bot_up'),
    (string)($db['charset'] ?? 'utf8mb4')
);

try {
    $pdo = new PDO(
        $dsn,
        (string)($db['user'] ?? 'root'),
        (string)($db['pass'] ?? ''),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "[DB ERROR] No se pudo conectar a MySQL: " . $e->getMessage() . "\n");
    exit(1);
}

$token = trim((string)($config['telegram']['bot_token'] ?? ''));
$timeout = (int)($config['telegram']['poll_timeout'] ?? 25);

if ($token === '' || $token === 'PEGA_AQUI_TU_TOKEN_DE_BOTFATHER') {
    fwrite(STDERR, "[ERROR] Configura un bot_token válido en config/config.php.\n");
    exit(1);
}

$apiBase = "https://api.telegram.org/bot{$token}";

function tgRequest(string $apiBase, string $method, array $params = []): ?array
{
    $url = $apiBase . '/' . $method;
    if ($method === 'getUpdates' && !empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $method === 'getUpdates' ? (($params['timeout'] ?? 25) + 10) : 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    if ($method !== 'getUpdates') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        fwrite(STDERR, "[cURL ERROR] " . curl_error($ch) . "\n");
        curl_close($ch);
        return null;
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300) {
        fwrite(STDERR, "[HTTP {$httpCode}] {$raw}\n");
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !($data['ok'] ?? false)) {
        fwrite(STDERR, "[Telegram API ERROR] {$raw}\n");
        return null;
    }

    return $data;
}

function sendMsg(string $apiBase, int|string $chatId, string $text, ?array $replyMarkup = null): void
{
    $payload = [
        'chat_id' => $chatId,
        'text' => $text,
    ];
    if ($replyMarkup !== null) {
        $payload['reply_markup'] = $replyMarkup;
    }
    tgRequest($apiBase, 'sendMessage', $payload);
}

function ackCallback(string $apiBase, string $callbackId): void
{
    tgRequest($apiBase, 'answerCallbackQuery', [
        'callback_query_id' => $callbackId,
    ]);
}

function ayudaTexto(): string
{
    return "Comandos disponibles:\n"
        . "• /start - Inicio y menú\n"
        . "• /ayuda - Ver comandos\n"
        . "• /vincular <matricula> - Vincular tu cuenta\n"
        . "• /materias - Ver materias\n"
        . "• /horarios - Ver horarios disponibles\n"
        . "• /reservar <id_horario> <tema> - Reservar asesoría\n"
        . "• /miscitas - Ver tus citas\n"
        . "• /cancelar <id_cita> - Cancelar una cita";
}

function obtenerUsuarioPorChat(PDO $pdo, int|string $chatId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombre, matricula, rol, telegramchat
         FROM usuarios_1
         WHERE telegramchat = :chat_id
         LIMIT 1'
    );
    $stmt->execute([':chat_id' => (string)$chatId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function manejarComando(string $apiBase, PDO $pdo, int|string $chatId, string $rawText, string $firstName): void
{
    $trimmed = trim($rawText);
    $parts = preg_split('/\s+/', $trimmed) ?: [];
    $cmd = strtolower($parts[0] ?? '');
    if (str_contains($cmd, '@')) {
        $cmd = explode('@', $cmd)[0];
    }

    try {
        switch ($cmd) {
            case '/start':
                $usuario = obtenerUsuarioPorChat($pdo, $chatId);
                $saludo = $firstName !== '' ? "Hola, {$firstName}" : "Hola";
                $estadoCuenta = $usuario
                    ? "Cuenta vinculada: {$usuario['nombre']} ({$usuario['matricula']})"
                    : "Cuenta no vinculada. Usa /vincular <matricula>";

                $texto = "{$saludo}\n{$estadoCuenta}\n\n" . ayudaTexto();
                $keyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => 'Ver ayuda', 'callback_data' => 'ver_ayuda']
                        ]
                    ]
                ];
                sendMsg($apiBase, $chatId, $texto, $keyboard);
                return;

            case '/ayuda':
                sendMsg($apiBase, $chatId, ayudaTexto());
                return;

            case '/vincular':
                $matricula = trim((string)($parts[1] ?? ''));
                if ($matricula === '') {
                    sendMsg($apiBase, $chatId, "Uso: /vincular <matricula>\nEjemplo: /vincular 189388");
                    return;
                }

                $stmt = $pdo->prepare(
                    'SELECT id_usuario, nombre, matricula, rol
                     FROM usuarios_1
                     WHERE matricula = :matricula
                     LIMIT 1'
                );
                $stmt->execute([':matricula' => $matricula]);
                $usuario = $stmt->fetch();

                if (!$usuario) {
                    sendMsg($apiBase, $chatId, "No se encontró ninguna cuenta con la matrícula {$matricula}.");
                    return;
                }

                $upd = $pdo->prepare(
                    'UPDATE usuarios_1
                     SET telegramchat = :chat_id
                     WHERE id_usuario = :id_usuario'
                );
                $upd->execute([
                    ':chat_id' => (string)$chatId,
                    ':id_usuario' => $usuario['id_usuario'],
                ]);

                sendMsg(
                    $apiBase,
                    $chatId,
                    "Cuenta vinculada correctamente a {$usuario['nombre']} ({$usuario['matricula']})."
                );
                return;

            case '/materias':
                $stmt = $pdo->query('SELECT id_materia, nombre FROM materias ORDER BY nombre ASC');
                $materias = $stmt->fetchAll();
                if (!$materias) {
                    sendMsg($apiBase, $chatId, "No hay materias registradas todavía.");
                    return;
                }

                $lineas = ["Materias disponibles:"];
                foreach ($materias as $m) {
                    $lineas[] = "• [{$m['id_materia']}] {$m['nombre']}";
                }
                sendMsg($apiBase, $chatId, implode("\n", $lineas));
                return;

            case '/horarios':
                $sql = "SELECT h.id_horario, m.nombre AS materia, u.nombre AS asesor,
                               h.fecha, h.hora_inicio, h.hora_fin, h.modalidad, h.cupo, h.estado
                        FROM horarios h
                        INNER JOIN materias m ON m.id_materia = h.id_materia
                        INNER JOIN usuarios_1 u ON u.id_usuario = h.id_asesor
                        WHERE h.cupo > 0
                        ORDER BY h.fecha ASC, h.hora_inicio ASC";
                $horarios = $pdo->query($sql)->fetchAll();

                if (!$horarios) {
                    sendMsg($apiBase, $chatId, "No hay horarios con cupo disponible por ahora.");
                    return;
                }

                $lineas = ["Horarios disponibles:"];
                foreach ($horarios as $h) {
                    $lineas[] = sprintf(
                        "• ID %d | %s | %s %s-%s (%s) | Cupo: %d | Asesor: %s",
                        $h['id_horario'],
                        $h['materia'],
                        $h['fecha'],
                        substr((string)$h['hora_inicio'], 0, 5),
                        substr((string)$h['hora_fin'], 0, 5),
                        $h['modalidad'],
                        $h['cupo'],
                        $h['asesor']
                    );
                }
                $lineas[] = "\nPara reservar: /reservar <id_horario> <tema>";
                sendMsg($apiBase, $chatId, implode("\n", $lineas));
                return;

            case '/reservar':
                $usuario = obtenerUsuarioPorChat($pdo, $chatId);
                if (!$usuario) {
                    sendMsg($apiBase, $chatId, "Primero vincula tu cuenta con: /vincular <matricula>");
                    return;
                }

                $idHorario = (int)($parts[1] ?? 0);
                $tema = '';
                if ($idHorario > 0 && preg_match('/^\/\S+\s+\d+\s+(.+)$/u', $trimmed, $m)) {
                    $tema = trim($m[1]);
                }

                if ($idHorario <= 0 || $tema === '') {
                    sendMsg($apiBase, $chatId, "Uso: /reservar <id_horario> <tema>\nEjemplo: /reservar 1 Dudas de SQL");
                    return;
                }

                $pdo->beginTransaction();

                $stmtH = $pdo->prepare(
                    'SELECT id_horario, cupo, estado
                     FROM horarios
                     WHERE id_horario = :id_horario
                     FOR UPDATE'
                );
                $stmtH->execute([':id_horario' => $idHorario]);
                $horario = $stmtH->fetch();

                if (!$horario) {
                    $pdo->rollBack();
                    sendMsg($apiBase, $chatId, "El horario con ID {$idHorario} no existe.");
                    return;
                }

                if ((int)$horario['cupo'] <= 0 || strtolower((string)$horario['estado']) === 'lleno') {
                    $pdo->rollBack();
                    sendMsg($apiBase, $chatId, "Ese horario ya no tiene cupo disponible.");
                    return;
                }

                $ins = $pdo->prepare(
                    'INSERT INTO citas (id_horario, id_alumno, tema, estado, observaciones)
                     VALUES (:id_horario, :id_alumno, :tema, :estado, :observaciones)'
                );
                $ins->execute([
                    ':id_horario' => $idHorario,
                    ':id_alumno' => $usuario['id_usuario'],
                    ':tema' => $tema,
                    ':estado' => 'reservada',
                    ':observaciones' => 'Reservada desde Telegram',
                ]);

                $nuevoCupo = (int)$horario['cupo'] - 1;
                $nuevoEstado = $nuevoCupo <= 0 ? 'lleno' : (string)$horario['estado'];
                $updH = $pdo->prepare(
                    'UPDATE horarios
                     SET cupo = :cupo, estado = :estado
                     WHERE id_horario = :id_horario'
                );
                $updH->execute([
                    ':cupo' => $nuevoCupo,
                    ':estado' => $nuevoEstado,
                    ':id_horario' => $idHorario,
                ]);

                $idCita = (int)$pdo->lastInsertId();
                $pdo->commit();

                sendMsg(
                    $apiBase,
                    $chatId,
                    "Cita registrada con éxito (Folio #{$idCita}).\nHorario ID: {$idHorario}\nTema: {$tema}"
                );
                return;

            case '/miscitas':
                $usuario = obtenerUsuarioPorChat($pdo, $chatId);
                if (!$usuario) {
                    sendMsg($apiBase, $chatId, "Primero vincula tu cuenta con: /vincular <matricula>");
                    return;
                }

                $stmt = $pdo->prepare(
                    'SELECT c.id_cita, m.nombre AS materia, h.fecha, h.hora_inicio, h.hora_fin, c.tema, c.estado
                     FROM citas c
                     INNER JOIN horarios h ON h.id_horario = c.id_horario
                     INNER JOIN materias m ON m.id_materia = h.id_materia
                     WHERE c.id_alumno = :id_alumno
                     ORDER BY c.id_cita DESC'
                );
                $stmt->execute([':id_alumno' => $usuario['id_usuario']]);
                $citas = $stmt->fetchAll();

                if (!$citas) {
                    sendMsg($apiBase, $chatId, "No tienes citas registradas.");
                    return;
                }

                $lineas = ["Tus citas:"];
                foreach ($citas as $c) {
                    $lineas[] = sprintf(
                        "• Folio #%d | %s | %s %s-%s | Tema: %s | Estado: %s",
                        $c['id_cita'],
                        $c['materia'],
                        $c['fecha'],
                        substr((string)$c['hora_inicio'], 0, 5),
                        substr((string)$c['hora_fin'], 0, 5),
                        $c['tema'] ?? 'Sin tema',
                        $c['estado']
                    );
                }
                sendMsg($apiBase, $chatId, implode("\n", $lineas));
                return;

            case '/cancelar':
                $usuario = obtenerUsuarioPorChat($pdo, $chatId);
                if (!$usuario) {
                    sendMsg($apiBase, $chatId, "Primero vincula tu cuenta con: /vincular <matricula>");
                    return;
                }

                $idCita = (int)($parts[1] ?? 0);
                if ($idCita <= 0) {
                    sendMsg($apiBase, $chatId, "Uso: /cancelar <id_cita>\nEjemplo: /cancelar 1");
                    return;
                }

                $pdo->beginTransaction();

                $stmtC = $pdo->prepare(
                    'SELECT id_cita, id_horario, estado
                     FROM citas
                     WHERE id_cita = :id_cita AND id_alumno = :id_alumno
                     FOR UPDATE'
                );
                $stmtC->execute([
                    ':id_cita' => $idCita,
                    ':id_alumno' => $usuario['id_usuario'],
                ]);
                $cita = $stmtC->fetch();

                if (!$cita) {
                    $pdo->rollBack();
                    sendMsg($apiBase, $chatId, "No encontré la cita #{$idCita} asociada a tu cuenta.");
                    return;
                }

                if (strtolower((string)$cita['estado']) === 'cancelada') {
                    $pdo->rollBack();
                    sendMsg($apiBase, $chatId, "La cita #{$idCita} ya estaba cancelada.");
                    return;
                }

                $updC = $pdo->prepare('UPDATE citas SET estado = :estado WHERE id_cita = :id_cita');
                $updC->execute([
                    ':estado' => 'cancelada',
                    ':id_cita' => $idCita,
                ]);

                $updH = $pdo->prepare(
                    'UPDATE horarios
                     SET cupo = cupo + 1, estado = :estado
                     WHERE id_horario = :id_horario'
                );
                $updH->execute([
                    ':estado' => 'disponible',
                    ':id_horario' => $cita['id_horario'],
                ]);

                $pdo->commit();
                sendMsg($apiBase, $chatId, "Cita #{$idCita} cancelada correctamente.");
                return;

            default:
                sendMsg($apiBase, $chatId, "Comando no reconocido. Usa /start o /ayuda.");
                return;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "[ERROR CMD] " . $e->getMessage() . "\n");
        sendMsg($apiBase, $chatId, "Ocurrió un error al consultar la base de datos. Intenta de nuevo.");
    }
}

$offset = 0;
fwrite(STDOUT, "Bot iniciado... Presiona Ctrl+C para detener.\n");

while (true) {
    $res = tgRequest($apiBase, 'getUpdates', [
        'offset' => $offset,
        'timeout' => $timeout,
    ]);

    if ($res === null) {
        sleep(3);
        continue;
    }

    foreach ($res['result'] as $update) {
        $updateId = (int)($update['update_id'] ?? 0);
        if ($updateId >= $offset) {
            $offset = $updateId + 1;
        }

        if (isset($update['callback_query'])) {
            $cb = $update['callback_query'];
            $cbId = (string)($cb['id'] ?? '');
            $data = (string)($cb['data'] ?? '');
            $chatId = $cb['message']['chat']['id'] ?? null;

            if ($cbId !== '') {
                ackCallback($apiBase, $cbId);
            }
            if ($chatId !== null && $data === 'ver_ayuda') {
                sendMsg($apiBase, $chatId, ayudaTexto());
            }
            continue;
        }

        if (isset($update['message']['text'])) {
            $msg = $update['message'];
            $chatId = $msg['chat']['id'];
            $text = (string)$msg['text'];
            $firstName = trim((string)($msg['from']['first_name'] ?? ''));

            if (str_starts_with($text, '/')) {
                manejarComando($apiBase, $pdo, $chatId, $text, $firstName);
            } else {
                sendMsg(
                    $apiBase,
                    $chatId,
                    "Escribe /start o /ayuda."
                );
            }
        }
    }
}