<?php

include 'config.php';

header("Content-Type: application/json");

$action = $_GET['action'] ?? '';

if ($action == 'dashboard') {

    $books = $conn->query("SELECT COUNT(*) AS total FROM Books")->fetch_assoc();
    $students = $conn->query("SELECT COUNT(*) AS total FROM Students")->fetch_assoc();
    $issued = $conn->query("SELECT COUNT(*) AS total FROM Issue_Return WHERE Status = 'Issued'")->fetch_assoc();

    echo json_encode([
        "total_books" => $books['total'],
        "total_students" => $students['total'],
        "issued_books" => $issued['total']
    ]);

} elseif ($action == 'books') {

    $result = $conn->query("SELECT * FROM Books ORDER BY Book_ID DESC");

    $books = [];

    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }

    echo json_encode($books);

} elseif ($action == 'students') {

    $result = $conn->query("SELECT * FROM Students ORDER BY Student_ID DESC");

    $students = [];

    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    echo json_encode($students);

} elseif ($action == 'issues') {

    $sql = "SELECT
                Issue_Return.Issue_ID,
                Books.Title,
                Students.Name,
                Issue_Return.Issue_Date,
                Issue_Return.Due_Date,
                Issue_Return.Status
            FROM Issue_Return
            INNER JOIN Books
            ON Issue_Return.Book_ID = Books.Book_ID
            INNER JOIN Students
            ON Issue_Return.Student_ID = Students.Student_ID
            ORDER BY Issue_Return.Issue_ID DESC";

    $result = $conn->query($sql);

    $issues = [];

    while ($row = $result->fetch_assoc()) {
        $issues[] = $row;
    }

    echo json_encode($issues);

} elseif ($action == 'add_book') {

    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $category = $_POST['category'] ?? '';
    $copies = (int)($_POST['copies'] ?? 0);

    if (trim($title) == '' || trim($author) == '' || $copies <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Enter valid book details"
        ]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO Books
        (Title, Author, Category, Total_Copies, Available_Copies)
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param("sssii", $title, $author, $category, $copies, $copies);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Book added successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Unable to add book"
        ]);
    }

} elseif ($action == 'add_student') {

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $department = $_POST['department'] ?? '';

    if (trim($name) == '' || trim($email) == '') {
        echo json_encode([
            "success" => false,
            "message" => "Enter valid student details"
        ]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO Students (Name, Email, Phone, Department)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param("ssss", $name, $email, $phone, $department);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Student registered successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Unable to register student. Check whether the email already exists."
        ]);
    }

} elseif ($action == 'issue_book') {

    $book_id = (int)($_POST['book_id'] ?? 0);
    $student_id = (int)($_POST['student_id'] ?? 0);
    $issue_date = $_POST['issue_date'] ?? '';
    $due_date = $_POST['due_date'] ?? '';

    if ($book_id <= 0 || $student_id <= 0 ||
        $issue_date == '' || $due_date == '' ||
        $due_date < $issue_date) {

        echo json_encode([
            "success" => false,
            "message" => "Enter valid issue details"
        ]);
        exit;
    }

    $conn->begin_transaction();

    try {

        $stmt = $conn->prepare(
            "UPDATE Books
             SET Available_Copies = Available_Copies - 1
             WHERE Book_ID = ? AND Available_Copies > 0"
        );

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        if ($stmt->affected_rows == 0) {
            throw new Exception("Book not available or invalid Book ID");
        }

        $stmt = $conn->prepare(
            "INSERT INTO Issue_Return
             (Book_ID, Student_ID, Issue_Date, Due_Date, Status)
             VALUES (?, ?, ?, ?, 'Issued')"
        );

        $stmt->bind_param("iiss", $book_id, $student_id, $issue_date, $due_date);
        $stmt->execute();

        $conn->commit();

        echo json_encode([
            "success" => true,
            "message" => "Book issued successfully"
        ]);

    } catch (Exception $e) {

        $conn->rollback();

        echo json_encode([
            "success" => false,
            "message" => $e->getMessage()
        ]);
    }

} elseif ($action == 'return_book') {

    $issue_id = (int)($_POST['issue_id'] ?? 0);

    if ($issue_id <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Enter a valid Issue ID"
        ]);
        exit;
    }

    $conn->begin_transaction();

    try {

        $stmt = $conn->prepare(
            "SELECT Book_ID
             FROM Issue_Return
             WHERE Issue_ID = ? AND Status = 'Issued'
             FOR UPDATE"
        );

        $stmt->bind_param("i", $issue_id);
        $stmt->execute();

        $record = $stmt->get_result()->fetch_assoc();

        if (!$record) {
            throw new Exception("Invalid Issue ID or book already returned");
        }

        $book_id = $record['Book_ID'];

        $stmt = $conn->prepare(
            "UPDATE Issue_Return
             SET Status = 'Returned', Return_Date = CURDATE()
             WHERE Issue_ID = ?"
        );

        $stmt->bind_param("i", $issue_id);
        $stmt->execute();

        $stmt = $conn->prepare(
            "UPDATE Books
             SET Available_Copies = Available_Copies + 1
             WHERE Book_ID = ?"
        );

        $stmt->bind_param("i", $book_id);
        $stmt->execute();

        $conn->commit();

        echo json_encode([
            "success" => true,
            "message" => "Book returned successfully"
        ]);

    } catch (Exception $e) {

        $conn->rollback();

        echo json_encode([
            "success" => false,
            "message" => $e->getMessage()
        ]);
    }

} else {

    echo json_encode([
        "success" => false,
        "message" => "Invalid API action"
    ]);
}

$conn->close();

?>