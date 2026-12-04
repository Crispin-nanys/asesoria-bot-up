<?php
declare(strict_types=1);

$configPath = __DIR__ . '/../config/config.php';
if (!file_exists($configPath)) {
    fwrite(STDERR, "[ERROR] Falta config/config.php.\n");
    exit(1);
}

$config  = require $configPath;
$token   = trim((string)($config['telegram']['bot_token'] ?? ''));
$timeout = (int)($config['telegram']['poll_timeout'] ?? 25);

if ($token === '' || $token === 'PEGA_AQUI_TU_TOKEN_DE_BOTFATHER') {
    fwrite(STDERR, "[ERROR] Configura un bot_token válido en config/config.php.\n");
    exit(1);
}

$dbConf = $config['db'] ?? [];
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $dbConf['host'] ?? '127.0.0.1',
    $dbConf['port'] ?? '3306',
    $dbConf['dbname'] ?? 'asesoria_bot_up',
    $dbConf['charset'] ?? 'utf8mb4'
);

try {
    $pdo = new PDO($dsn, $dbConf['user'] ?? 'root', $dbConf['pass'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, "[DB ERROR] " . $e->getMessage() . "\n");
    exit(1);
}

$apiBase   = "https://api.telegram.org/bot{$token}";
$stateFile = __DIR__ . '/bot_estado.json';

function cargarEstado(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $raw  = file_get_contents($path);
    $data = json_decode((string)$raw, true);
    return is_array($data) ? $data : [];
}

function guardarEstado(string $path, array $data): void
{
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function tgRequest(string $apiBase, string $method, array $params = []): ?array
{
    $url = $apiBase . '/' . $method;
    if ($method === 'getUpdates' && !empty($params)) {
        $url .= '?' . http_build_query($params);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $method === 'getUpdates' ? (($params['timeout'] ?? 25) + 10) : 15,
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
        'text'    => $text,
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
    return "🤖 *Asesoría Bot UP* — Comandos disponibles:\n"
        . "🚀 /start — Bienvenida y menú rápido\n"
        . "❓ /ayuda — Ver lista de comandos\n"
        . "🎓 /alumno MATRICULA — Seleccionar cuenta de alumno\n"
        . "📚 /materias — Consultar materias registradas\n"
        . "🕒 /horarios — Ver horarios con cupo disponible\n"
        . "📅 /reservar — Agendar una asesoría paso a paso\n"
        . "📌 /miscitas — Consultar tus citas activas\n"
        . "❌ /cancelar — Cancelar una cita activa";
}

function buscarAlumnoPorMatricula(PDO $pdo, string $matricula): ?array
{
    $stmt = $pdo->prepare("
        SELECT id_usuario, nombre, matricula, rol
        FROM usuarios_1
        WHERE matricula = ?
        LIMIT 1
    ");
    $stmt->execute([$matricula]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function obtenerMaterias(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT id_materia, nombre
        FROM materias
        ORDER BY id_materia ASC
    ");
    return $stmt ? $stmt->fetchAll() : [];
}

function obtenerHorariosDisponibles(PDO $pdo, ?int $idMateria = null): array
{
    $sql = "
        SELECT
            h.id_horario,
            m.nombre AS materia,
            u.nombre AS asesor,
            h.modalidad,
            h.fecha,
            TIME_FORMAT(h.hora_inicio, '%H:%i') AS hora_inicio,
            TIME_FORMAT(h.hora_fin, '%H:%i') AS hora_fin,
            COALESCE(h.lugar_enlace, 'Por definir') AS lugar_enlace,
            h.cupo,
            COUNT(c.id_cita) AS ocupados
        FROM horarios h
        INNER JOIN materias m ON h.id_materia = m.id_materia
        INNER JOIN usuarios_1 u ON h.id_asesor = u.id_usuario
        LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
    ";

    $params = [];
    if ($idMateria !== null && $idMateria > 0) {
        $sql .= " WHERE h.id_materia = ?";
        $params[] = $idMateria;
    }

    $sql .= "
        GROUP BY h.id_horario, m.nombre, u.nombre, h.modalidad, h.fecha, h.hora_inicio, h.hora_fin, lugar_enlace, h.cupo
        HAVING ocupados < h.cupo
        ORDER BY h.fecha ASC, h.hora_inicio ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtenerCitasAlumno(PDO $pdo, int $idAlumno): array
{
    $stmt = $pdo->prepare("
        SELECT
            c.id_cita,
            c.id_horario,
            c.tema,
            c.estado,
            m.nombre AS materia,
            h.fecha,
            TIME_FORMAT(h.hora_inicio, '%H:%i') AS hora_inicio,
            TIME_FORMAT(h.hora_fin, '%H:%i') AS hora_fin,
            COALESCE(h.lugar_enlace, 'Por definir') AS lugar_enlace
        FROM citas c
        INNER JOIN horarios h ON c.id_horario = h.id_horario
        INNER JOIN materias m ON h.id_materia = m.id_materia
        WHERE c.id_alumno = ? AND c.estado <> 'cancelada'
        ORDER BY h.fecha ASC, h.hora_inicio ASC
    ");
    $stmt->execute([$idAlumno]);
    return $stmt->fetchAll();
}

function enviarMaterias(string $apiBase, PDO $pdo, int|string $chatId): void
{
    $materias = obtenerMaterias($pdo);
    if (empty($materias)) {
        sendMsg($apiBase, $chatId, "📭 No hay materias registradas en la base de datos.");
        return;
    }

    $lineas       = ["📚 *Materias registradas:*"];
    $filasBotones = [];
    foreach ($materias as $m) {
        $idMat          = (int)$m['id_materia'];
        $nombre         = (string)$m['nombre'];
        $lineas[]       = "• 📖 {$nombre}";
        $filasBotones[] = [
            ['text' => "🕒 {$nombre}", 'callback_data' => "ver_hor_{$idMat}"]
        ];
    }

    sendMsg($apiBase, $chatId, implode("\n", $lineas), [
        'inline_keyboard' => $filasBotones
    ]);
}

function enviarHorarios(string $apiBase, PDO $pdo, int|string $chatId, ?int $idMateria = null, bool $modoReserva = false): void
{
    $horarios = obtenerHorariosDisponibles($pdo, $idMateria);
    if (empty($horarios)) {
        sendMsg($apiBase, $chatId, "⚠️ No hay horarios con cupo disponible en este momento.");
        return;
    }

    $lineas       = ["🕒 *Horarios disponibles:*"];
    $filasBotones = [];
    foreach ($horarios as $h) {
        $idHor    = (int)$h['id_horario'];
        $disp     = (int)$h['cupo'] - (int)$h['ocupados'];
        $lineas[] = "📌 *{$h['materia']}*\n"
            . "   🗓️ {$h['fecha']} | ⏰ {$h['hora_inicio']} - {$h['hora_fin']}\n"
            . "   👨‍🏫 {$h['asesor']} | 📍 {$h['modalidad']} ({$h['lugar_enlace']})\n"
            . "   🎟️ Cupo disponible: {$disp}";

        if ($modoReserva) {
            $filasBotones[] = [
                ['text' => "✅ Elegir #{$idHor} ({$h['fecha']} {$h['hora_inicio']})", 'callback_data' => "sel_hor_{$idHor}"]
            ];
        }
    }

    sendMsg($apiBase, $chatId, implode("\n\n", $lineas), $modoReserva ? ['inline_keyboard' => $filasBotones] : null);
}

function enviarMisCitas(string $apiBase, PDO $pdo, int|string $chatId, array $estadoChat, bool $modoCancelar = false): void
{
    $idAlumno = (int)($estadoChat['id_usuario'] ?? 0);
    if ($idAlumno <= 0) {
        sendMsg($apiBase, $chatId, "🎓 Primero indica tu matrícula con:\n`/alumno MATRICULA` (ejemplo: `/alumno 180123`)");
        return;
    }

    $citas = obtenerCitasAlumno($pdo, $idAlumno);
    if (empty($citas)) {
        sendMsg($apiBase, $chatId, "📭 No tienes citas activas registradas.");
        return;
    }

    $lineas       = ["📌 *Tus citas activas:*"];
    $filasBotones = [];
    foreach ($citas as $c) {
        $idCita   = (int)$c['id_cita'];
        $tema     = trim((string)($c['tema'] ?? '')) !== '' ? (string)$c['tema'] : 'Sin tema';
        $lineas[] = "🗓️ *Cita #{$idCita} — {$c['materia']}*\n"
            . "   ⏰ {$c['fecha']} ({$c['hora_inicio']} - {$c['hora_fin']}) | 📍 {$c['lugar_enlace']}\n"
            . "   📝 Tema: {$tema} | 🔖 Estado: {$c['estado']}";

        if ($modoCancelar) {
            $filasBotones[] = [
                ['text' => "🗑️ Cancelar cita #{$idCita} ({$c['materia']})", 'callback_data' => "canc_cita_{$idCita}"]
            ];
        }
    }

    sendMsg($apiBase, $chatId, implode("\n\n", $lineas), $modoCancelar ? ['inline_keyboard' => $filasBotones] : null);
}

function manejarComando(string $apiBase, PDO $pdo, int|string $chatId, string $rawText, string $firstName, array &$estados, string $stateFile): void
{
    $parts = preg_split('/\s+/', trim($rawText)) ?: [];
    $cmd   = strtolower($parts[0] ?? '');
    if (str_contains($cmd, '@')) {
        $cmd = explode('@', $cmd)[0];
    }

    $keyChat = (string)$chatId;
    if (!isset($estados[$keyChat])) {
        $estados[$keyChat] = [];
    }

    switch ($cmd) {
        case '/start':
            $saludo   = $firstName !== '' ? "👋 ¡Hola, {$firstName}!" : "👋 ¡Hola!";
            $texto    = "{$saludo}\n\n" . ayudaTexto();
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '❓ Ayuda', 'callback_data' => 'ver_ayuda'],
                        ['text' => '📚 Materias', 'callback_data' => 'ver_materias']
                    ],
                    [
                        ['text' => '🕒 Horarios', 'callback_data' => 'ver_hor_all']
                    ]
                ]
            ];
            sendMsg($apiBase, $chatId, $texto, $keyboard);
            return;

        case '/ayuda':
            sendMsg($apiBase, $chatId, ayudaTexto());
            return;

        case '/alumno':
            $matricula = trim((string)($parts[1] ?? ''));
            if ($matricula === '') {
                sendMsg($apiBase, $chatId, "⚠️ Uso: `/alumno MATRICULA` (ejemplo: `/alumno 180123`)");
                return;
            }
            $alumno = buscarAlumnoPorMatricula($pdo, $matricula);
            if (!$alumno) {
                sendMsg($apiBase, $chatId, "❌ No se encontró ningún usuario con la matrícula *{$matricula}*.");
                return;
            }
            $estados[$keyChat]['id_usuario'] = (int)$alumno['id_usuario'];
            $estados[$keyChat]['nombre']     = (string)$alumno['nombre'];
            $estados[$keyChat]['matricula']  = (string)$alumno['matricula'];
            unset($estados[$keyChat]['paso'], $estados[$keyChat]['id_horario']);
            guardarEstado($stateFile, $estados);

            sendMsg($apiBase, $chatId, "✅ Cuenta seleccionada: *{$alumno['nombre']}* ({$alumno['matricula']}).\nYa puedes usar 📅 `/reservar` o 📌 `/miscitas`.");
            return;

        case '/materias':
            enviarMaterias($apiBase, $pdo, $chatId);
            return;

        case '/horarios':
            enviarHorarios($apiBase, $pdo, $chatId, null, false);
            return;

        case '/reservar':
            $idAlumno = (int)($estados[$keyChat]['id_usuario'] ?? 0);
            if ($idAlumno <= 0) {
                sendMsg($apiBase, $chatId, "🎓 Primero selecciona tu matrícula con:\n`/alumno MATRICULA`");
                return;
            }
            $estados[$keyChat]['paso'] = 'esperando_horario';
            guardarEstado($stateFile, $estados);
            enviarHorarios($apiBase, $pdo, $chatId, null, true);
            return;

        case '/miscitas':
            enviarMisCitas($apiBase, $pdo, $chatId, $estados[$keyChat], false);
            return;

        case '/cancelar':
            enviarMisCitas($apiBase, $pdo, $chatId, $estados[$keyChat], true);
            return;

        default:
            sendMsg($apiBase, $chatId, "🤔 Comando no reconocido. Usa 🚀 `/start` o ❓ `/ayuda`.");
            return;
    }
}

$offset = 0;
fwrite(STDOUT, "🤖 Bot Asesoría Bot UP conectado a asesoria_bot_up... Presiona Ctrl+C para detener.\n");

while (true) {
    $res = tgRequest($apiBase, 'getUpdates', [
        'offset'  => $offset,
        'timeout' => $timeout,
    ]);

    if ($res === null) {
        sleep(3);
        continue;
    }

    $estados = cargarEstado($stateFile);

    foreach ($res['result'] as $update) {
        $updateId = (int)($update['update_id'] ?? 0);
        if ($updateId >= $offset) {
            $offset = $updateId + 1;
        }

        if (isset($update['callback_query'])) {
            $cb     = $update['callback_query'];
            $cbId   = (string)($cb['id'] ?? '');
            $data   = (string)($cb['data'] ?? '');
            $chatId = $cb['message']['chat']['id'] ?? null;

            if ($cbId !== '') {
                ackCallback($apiBase, $cbId);
            }

            if ($chatId === null) {
                continue;
            }

            $keyChat = (string)$chatId;
            if (!isset($estados[$keyChat])) {
                $estados[$keyChat] = [];
            }

            if ($data === 'ver_ayuda') {
                sendMsg($apiBase, $chatId, ayudaTexto());
            } elseif ($data === 'ver_materias') {
                enviarMaterias($apiBase, $pdo, $chatId);
            } elseif ($data === 'ver_hor_all') {
                enviarHorarios($apiBase, $pdo, $chatId, null, false);
            } elseif (str_starts_with($data, 'ver_hor_')) {
                $idMat = (int)substr($data, strlen('ver_hor_'));
                enviarHorarios($apiBase, $pdo, $chatId, $idMat, false);
            } elseif (str_starts_with($data, 'sel_hor_')) {
                $idHor = (int)substr($data, strlen('sel_hor_'));
                $estados[$keyChat]['id_horario'] = $idHor;
                $estados[$keyChat]['paso']       = 'esperando_tema';
                guardarEstado($stateFile, $estados);
                sendMsg($apiBase, $chatId, "🗓️ Horario *#{$idHor}* seleccionado.\n📝 Escribe ahora el tema de tu asesoría:");
            } elseif (str_starts_with($data, 'canc_cita_')) {
                $idCita   = (int)substr($data, strlen('canc_cita_'));
                $idAlumno = (int)($estados[$keyChat]['id_usuario'] ?? 0);
                if ($idAlumno <= 0) {
                    sendMsg($apiBase, $chatId, "🎓 Primero selecciona tu matrícula con `/alumno MATRICULA`.");
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE citas
                        SET estado = 'cancelada'
                        WHERE id_cita = ? AND id_alumno = ? AND estado <> 'cancelada'
                    ");
                    $stmt->execute([$idCita, $idAlumno]);
                    if ($stmt->rowCount() > 0) {
                        sendMsg($apiBase, $chatId, "🗑️ Cita *#{$idCita}* cancelada correctamente.");
                    } else {
                        sendMsg($apiBase, $chatId, "⚠️ No se pudo cancelar la cita *#{$idCita}*.");
                    }
                }
            }
            continue;
        }

        if (isset($update['message']['text'])) {
            $msg       = $update['message'];
            $chatId    = $msg['chat']['id'];
            $text      = trim((string)$msg['text']);
            $firstName = trim((string)($msg['from']['first_name'] ?? ''));
            $keyChat   = (string)$chatId;

            if (!isset($estados[$keyChat])) {
                $estados[$keyChat] = [];
            }

            if (str_starts_with($text, '/')) {
                manejarComando($apiBase, $pdo, $chatId, $text, $firstName, $estados, $stateFile);
            } elseif (($estados[$keyChat]['paso'] ?? '') === 'esperando_tema') {
                $idAlumno  = (int)($estados[$keyChat]['id_usuario'] ?? 0);
                $idHorario = (int)($estados[$keyChat]['id_horario'] ?? 0);

                if ($idAlumno <= 0 || $idHorario <= 0 || $text === '') {
                    sendMsg($apiBase, $chatId, "⚠️ Faltan datos para reservar. Usa 📅 `/reservar` de nuevo.");
                } else {
                    $stmtDup = $pdo->prepare("
                        SELECT id_cita FROM citas
                        WHERE id_horario = ? AND id_alumno = ? AND estado <> 'cancelada'
                        LIMIT 1
                    ");
                    $stmtDup->execute([$idHorario, $idAlumno]);

                    if ($stmtDup->fetch()) {
                        sendMsg($apiBase, $chatId, "⚠️ Ya tienes una cita activa en ese horario.");
                    } else {
                        $stmtCupo = $pdo->prepare("
                            SELECT h.cupo, COUNT(c.id_cita) AS ocupados
                            FROM horarios h
                            LEFT JOIN citas c ON c.id_horario = h.id_horario AND c.estado <> 'cancelada'
                            WHERE h.id_horario = ?
                            GROUP BY h.id_horario, h.cupo
                        ");
                        $stmtCupo->execute([$idHorario]);
                        $infoCupo = $stmtCupo->fetch();

                        if (!$infoCupo || (int)$infoCupo['ocupados'] >= (int)$infoCupo['cupo']) {
                            sendMsg($apiBase, $chatId, "🚫 Ese horario ya no tiene cupo disponible.");
                        } else {
                            $stmtIns = $pdo->prepare("
                                INSERT INTO citas (id_horario, id_alumno, tema, estado)
                                VALUES (?, ?, ?, 'confirmada')
                            ");
                            $stmtIns->execute([$idHorario, $idAlumno, $text]);
                            sendMsg($apiBase, $chatId, "🎉 ¡Cita confirmada en el horario *#{$idHorario}*!\n📝 Tema: {$text}");
                        }
                    }
                }

                unset($estados[$keyChat]['paso'], $estados[$keyChat]['id_horario']);
                guardarEstado($stateFile, $estados);
            } else {
                sendMsg($apiBase, $chatId, "💬 Escribe 🚀 `/start` o ❓ `/ayuda`.");
            }
        }
    }
}