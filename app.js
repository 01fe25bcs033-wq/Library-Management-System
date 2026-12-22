const API = "api.php?action=";

// LOAD DASHBOARD
async function loadDashboard() {

    const response = await fetch(API + "dashboard");
    const data = await response.json();

    document.getElementById("totalBooks").textContent = data.total_books;
    document.getElementById("totalStudents").textContent = data.total_students;
    document.getElementById("issuedBooks").textContent = data.issued_books;
}


// LOAD BOOKS
async function loadBooks() {

    const response = await fetch(API + "books");
    const books = await response.json();

    document.getElementById("booksTable").innerHTML = books.map(book => `
        <tr>
            <td>${book.Book_ID}</td>
            <td>${book.Title}</td>
            <td>${book.Author}</td>
            <td>${book.Category ?? ""}</td>
            <td>${book.Available_Copies}</td>
        </tr>
    `).join("");
}


// LOAD STUDENTS
async function loadStudents() {

    const response = await fetch(API + "students");
    const students = await response.json();

    document.getElementById("studentsTable").innerHTML = students.map(student => `
        <tr>
            <td>${student.Student_ID}</td>
            <td>${student.Name}</td>
            <td>${student.Email ?? ""}</td>
            <td>${student.Department ?? ""}</td>
        </tr>
    `).join("");
}


// LOAD ISSUE RECORDS
async function loadIssues() {

    const response = await fetch(API + "issues");
    const issues = await response.json();

    document.getElementById("issuesTable").innerHTML = issues.map(issue => `
        <tr>
            <td>${issue.Issue_ID}</td>
            <td>${issue.Title}</td>
            <td>${issue.Name}</td>
            <td>${issue.Issue_Date}</td>
            <td>${issue.Due_Date}</td>
            <td>${issue.Status}</td>
        </tr>
    `).join("");
}


// ADD NEW BOOK
document.getElementById("bookForm").addEventListener("submit", async function(e) {

    e.preventDefault();

    const formData = new FormData();

    formData.append("title", document.getElementById("bookTitle").value);
    formData.append("author", document.getElementById("bookAuthor").value);
    formData.append("category", document.getElementById("bookCategory").value);
    formData.append("copies", document.getElementById("bookCopies").value);

    const response = await fetch(API + "add_book", {
        method: "POST",
        body: formData
    });

    const result = await response.json();

    alert(result.message);

    if (result.success) {
        this.reset();
        loadDashboard();
        loadBooks();
    }
});


// REGISTER NEW STUDENT
document.getElementById("studentForm").addEventListener("submit", async function(e) {

    e.preventDefault();

    const formData = new FormData();

    formData.append("name", document.getElementById("studentName").value);
    formData.append("email", document.getElementById("studentEmail").value);
    formData.append("phone", document.getElementById("studentPhone").value);
    formData.append("department", document.getElementById("studentDepartment").value);

    const response = await fetch(API + "add_student", {
        method: "POST",
        body: formData
    });

    const result = await response.json();

    alert(result.message);

    if (result.success) {
        this.reset();
        loadDashboard();
        loadStudents();
    }
});


// ISSUE A BOOK
document.getElementById("issueForm").addEventListener("submit", async function(e) {

    e.preventDefault();

    const formData = new FormData();

    formData.append("book_id", document.getElementById("issueBookId").value);
    formData.append("student_id", document.getElementById("issueStudentId").value);
    formData.append("issue_date", document.getElementById("issueDate").value);
    formData.append("due_date", document.getElementById("dueDate").value);

    const response = await fetch(API + "issue_book", {
        method: "POST",
        body: formData
    });

    const result = await response.json();

    alert(result.message);

    if (result.success) {
        this.reset();
        loadDashboard();
        loadBooks();
        loadIssues();
    }
});


// RETURN A BOOK
document.getElementById("returnForm").addEventListener("submit", async function(e) {

    e.preventDefault();

    const formData = new FormData();

    formData.append("issue_id", document.getElementById("returnIssueId").value);

    const response = await fetch(API + "return_book", {
        method: "POST",
        body: formData
    });

    const result = await response.json();

    alert(result.message);

    if (result.success) {
        this.reset();
        loadDashboard();
        loadBooks();
        loadIssues();
    }
});


// LOAD ALL DATA WHEN PAGE OPENS
loadDashboard();
loadBooks();
loadStudents();
loadIssues();