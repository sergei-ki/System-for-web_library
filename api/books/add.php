<?php
require_once __DIR__ . '/../../config/library_db.php';

session_start();

// проверка авторизации
/*if (!isset($_SESSION['user_id'])) {
    header("Location: /modules/auth/login.php");
    exit;
}*/

$errors = [];
$success = '';

// список авторов и жанров для выпадающих списков
//(В будущем добавить возможность самостоятельного добавления новых авторов через форму (условно "Добавить автора" в выпадающем сиске))
//(аналогично с жанрами)
$authors = $pdo->query("SELECT id, full_name, surname FROM authors ORDER BY surname")->fetchAll(PDO::FETCH_ASSOC);
$genres = $pdo->query("SELECT id, genre_name FROM genres ORDER BY genre_name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // данные из формы
    $title           = trim($_POST['title'] ?? '');
    $isbn            = trim($_POST['isbn'] ?? '');
    $publish_year    = (int)($_POST['publish_year'] ?? 0);
    $description     = trim($_POST['description'] ?? '');
    $total_count     = (int)($_POST['total_count'] ?? 0);
    $available_count = (int)($_POST['available_count'] ?? 0);
    $selected_authors = $_POST['authors'] ?? [];
    $selected_genres  = $_POST['genres'] ?? [];

    // проверка формы
    if (empty($title)) {
        $errors[] = "Введите название книги";
    }
    if (!empty($isbn) && !preg_match('/^(?:ISBN(?:-1[03])?:?\s*)?(?=[0-9X]{10}$|(?=(?:[0-9]+[-\s]){3}[0-9]$|(?=(?:[0-9]+[-\s]){4}[0-9]$))[0-9X-]{13}$)[0-9X-]+$/', $isbn)) {
        $errors[] = "Некорректный ISBN";
    }

    // реализовать автоматический подсчет (добавили книгу с теми же данными - общее количесвто автоматически увеличилось)
    // добавить возможнотсть выбора/добавления издания книги
    /*if ($total_count < 0) {
        $errors[] = "Общее количество книг не может быть отрицательным";
    }
    if ($available_count < 0 || $available_count > $total_count) {
        $errors[] = "Количество доступных книг должно быть от 0 до общего количества";
    }*/

    if (empty($selected_authors)) {
        $errors[] = "Выберите хотя бы одного автора";
    }
    if (empty($selected_genres)) {
        $errors[] = "Выберите хотя бы один жанр";
    }

    // добавление книги
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // вставка
            $stmt = $pdo->prepare("
                INSERT INTO books (title, isbn, publish_year, description, total_count, available_count)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title,
                $isbn ?: null,
                $publish_year ?: null,
                $description ?: null,
                $total_count,
                $available_count
            ]);

            $book_id = $pdo->lastInsertId();

            // связь с авторами
            $stmt_author = $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)");
            foreach ($selected_authors as $author_id) {
                $stmt_author->execute([$book_id, (int)$author_id]);
            }

            // связь с жанрами
            $stmt_genre = $pdo->prepare("INSERT INTO book_genres (book_id, genre_id) VALUES (?, ?)");
            foreach ($selected_genres as $genre_id) {
                $stmt_genre->execute([$book_id, (int)$genre_id]);
            }

            $pdo->commit();

            $success = "Книга «{$title}» успешно добавлена!";

            // очискта формы
            $_POST = [];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка при добавлении книги: " . $e->getMessage();
        }
    }
}
