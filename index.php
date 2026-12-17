<?php
// 1. Отримуємо JSON з REST API (GET-параметри user та pass)
$url = 'http://lab.vntu.org/api-server/lab8.php?' . http_build_query([
    'user' => 'student',
    'pass' => 'p@ssw0rd',
]);

// Тестовий режим (?test=1): локальний файл замість сервера, поки API недоступний
$isTest = isset($_GET['test']);
$json = file_get_contents($isTest ? __DIR__ . '/test.json' : $url);
if ($json === false) {
    exit('Не вдалося отримати дані з API');
}

// 2. Перетворюємо JSON у об'єкти PHP
$data = json_decode($json);
if (json_last_error() !== JSON_ERROR_NONE) {
    exit('Помилка JSON: ' . json_last_error_msg());
}

// Чи є значення списком об'єктів (наприклад, списком людей)
function isObjectList($value): bool
{
    return is_array($value) && isset($value[0]) && is_object($value[0]);
}

// Чи є об'єкт записом про людину: має прості поля і не містить списків об'єктів
function isPerson(object $item): bool
{
    $hasScalar = false;
    foreach (get_object_vars($item) as $value) {
        if (isObjectList($value)) {
            return false;
        }
        if (!is_object($value) && !is_array($value)) {
            $hasScalar = true;
        }
    }
    return $hasScalar;
}

// 3. Обходимо всю структуру та збираємо записи про людей в один масив
function collectPeople($node, array &$people): void
{
    if (is_object($node) && isPerson($node)) {
        $people[] = flatten($node);
    } elseif (is_object($node) || is_array($node)) {
        foreach ((array) $node as $child) {
            collectPeople($child, $people);
        }
    }
}

// Вкладені поля перетворюємо на окремі колонки (name.first тощо)
function flatten($item, string $prefix = ''): array
{
    $row = [];
    foreach ((array) $item as $key => $value) {
        $name = $prefix . $key;
        if (is_object($value)) {
            $row += flatten($value, $name . '.');
        } elseif (is_array($value)) {
            $row[$name] = implode(', ', array_map(
                fn($v) => is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE),
                $value
            ));
        } else {
            $row[$name] = $value;
        }
    }
    return $row;
}

$people = [];
collectPeople($data, $people);

// Список усіх колонок (у різних записів поля можуть відрізнятися)
$columns = [];
foreach ($people as $person) {
    $columns += array_flip(array_keys($person));
}
$columns = array_keys($columns);

// Захист від HTML-ін'єкцій під час виведення
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Лабораторна робота №8</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        table { border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 8px 14px; text-align: left; }
        th { background: #eee; }
    </style>
</head>
<body>
    <?php if ($isTest): ?>
        <h1>ТЕСТОВІ ДАНІ (не з сервера університету)</h1>
    <?php else: ?>
        <h1>Дані, отримані з REST API</h1>
    <?php endif; ?>
    <table>
        <tr>
            <th>№</th>
            <?php foreach ($columns as $column): ?>
                <th><?= e($column) ?></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($people as $i => $person): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <?php foreach ($columns as $column): ?>
                    <td><?= e($person[$column] ?? '') ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
