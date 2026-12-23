# Technical report: Task Manager
1. **Choices:** PHP 8 without frameworks, MySQL, PDO, HTML5, CSS Grid/Flexbox, Chart.js.
2. **Database:** my previous schema, extended with AUTO_INCREMENT, timestamps and tags.
3. **Relationships:** category, status, priority and difficulty are one-to-many with TASK.
4. **Many-to-many:** a task has several tags and a tag belongs to several tasks (TASK_TAG).
5. **Architecture:** `classes.php` holds the business logic and SQL; the page files handle requests and HTML.
6. **OOP:** `Task` class, plus `Category`, `Status`, `Priority`, `Difficulty`, `Tag` extending `Lookup`.
7. **Security:** prepared statements, output escaping (XSS), CSRF tokens, server-side validation.
8. **Sessions:** CSRF token, confirmation messages, remembered filters.
9. **Good practices:** transaction on save, one shared filter builder, foreign keys.
10. **Features:** overdue and upcoming tasks, completion rate, monthly productivity, CSV export.
