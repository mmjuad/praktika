<?php
// Подключение к базе данных
$mysqli = new mysqli("localhost", "root", "", "praktika");

// Проверка соединения
if ($mysqli->connect_error) {
    die("Ошибка подключения: " . $mysqli->connect_error);
}

// Установка кодировки
$mysqli->set_charset("utf8");

// Массив переводов названий полей
$fieldTranslations = [
    'ID' => 'ID работника',
    'Name' => 'Имя', 'S_Name' => 'Фамилия', 'T_Name' => 'Отчество',

    // Добавьте другие переводы для ваших полей
    // Например: 'name' => 'название', 'type' => 'тип', 'quantity' => 'количество'
];

// Обработка сохранения редактирования
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_edit'])) {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    
    // Используем подготовленные выражения для безопасности
    $sql = "UPDATE person SET `$field` = ? WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    
    if ($stmt) {
        // Привязываем параметры
        $stmt->bind_param("si", $_POST['value'], $id);
        if ($stmt->execute()) {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            echo "Ошибка при сохранении: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Ошибка подготовки запроса: " . $mysqli->error;
    }
}

// Обработка POST запросов (добавление)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $fields = [];
        $values = [];
        
        foreach ($_POST as $key => $value) {
            if ($key !== 'action') {
                $fields[] = $key;
                $values[] = $mysqli->real_escape_string($value);
            }
        }
        
        if (!empty($fields)) {
            $placeholders = str_repeat('?,', count($fields) - 1) . '?';
            $sql = "INSERT INTO person (" . implode(', ', $fields) . ") VALUES ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            
            if ($stmt) {
                $types = str_repeat('s', count($values));
                $stmt->bind_param($types, ...$values);
                
                if ($stmt->execute()) {
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                }
                $stmt->close();
            }
        }
    }
}

// Обработка удаления записи
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_sql = "DELETE FROM person WHERE id = ?";
    $stmt = $mysqli->prepare($delete_sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
            exit();
        }
        $stmt->close();
    }
}

  
// Запрос для получения данных из таблицы person
$sql = "SELECT * FROM person";
$result = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Таблица Ответственные</title>
    <!-- Подключение внешнего CSS файла -->
    <link rel="stylesheet" href="styles/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Таблица Ответственные</h1>
            <div class="connection-status">
                Подключено к MariaDB/MySQL
            </div>
        </div>
        
        <div class="content">
            <div class="controls">
                <div class="info-box">
                    <div class="info-text">
                        Общее количество записей в таблице:
                    </div>
                    <div class="count-badge">
                        <?php echo $result ? $result->num_rows : 0; ?>
                    </div>
                </div>
                <div class="action-buttons">
                    <button class="btn btn-add" onclick="openAddModal()">
                        <span>➕</span> Добавить запись
                    </button>
                </div>
            </div>
            
            <div class="table-container">
                <?php if ($result && $result->num_rows > 0): ?>
                    <table id="dataTable">
                        <thead>
                            <tr>
                                <?php
                                $fields = $result->fetch_fields();
                                
                                foreach ($fields as $field) {
                                    $displayName = $fieldTranslations[$field->name] ?? $field->name;
                                    echo "<th>" . htmlspecialchars($displayName) . "</th>";
                                }
                                ?>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result->data_seek(0);
                            while ($row = $result->fetch_assoc()):
                                $rowId = $row['ID'];
                            ?>
                                <tr id="row_<?php echo $rowId; ?>">
                                    <?php 
                                    foreach ($row as $field => $value): 
                                    ?>
                                        <td class="editable-cell" 
                                            data-id="<?php echo $rowId; ?>"
                                            data-field="<?php echo htmlspecialchars($field); ?>"
                                            onclick="startEdit(this, '<?php echo htmlspecialchars($field); ?>')">
                                            
                                            <?php if ($field === 'ID' || $field === 'id'): ?>
                                                <!-- ID не редактируется, только отображается -->
                                                <span class="cell-value"><?php echo htmlspecialchars($value); ?></span>
                                            <?php else: ?>
                                                <!-- Редактируемое поле с формой -->
                                                <span class="cell-value" id="value_<?php echo $rowId; ?>_<?php echo $field; ?>">
                                                    <?php echo htmlspecialchars($value); ?>
                                                </span>
                                                <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" 
                                                      class="edit-form" 
                                                      id="form_<?php echo $rowId; ?>_<?php echo $field; ?>"
                                                      style="display: none;"
                                                      onsubmit="return validateEdit(this, event)">
                                                    <input type="hidden" name="save_edit" value="1">
                                                    <input type="hidden" name="id" value="<?php echo $rowId; ?>">
                                                    <input type="hidden" name="field" value="<?php echo htmlspecialchars($field); ?>">
                                                    <input type="text" 
                                                           name="value" 
                                                           class="edit-input" 
                                                           value="<?php echo htmlspecialchars($value); ?>"
                                                           onkeypress="handleKeyPress(event, this, <?php echo $rowId; ?>, '<?php echo htmlspecialchars($field); ?>')"
                                                           onblur="handleBlur(event, this, <?php echo $rowId; ?>, '<?php echo htmlspecialchars($field); ?>')">
                                                    <div class="edit-actions">
                                                        <button type="submit" class="btn btn-save">💾 Сохранить</button>
                                                        <button type="button" class="btn btn-cancel" 
                                                                onclick="cancelAllEdits(<?php echo $rowId; ?>)">✖ Отмена</button>
                                                    </div>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    <?php 
                                    endforeach; 
                                    ?>
                                    <td class="actions-cell">
                                        <button class="btn btn-delete" onclick="confirmDelete(<?php echo $rowId; ?>)">🗑️ Удалить</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php elseif ($result && $result->num_rows === 0): ?>
                    <div class="empty-table">
                        <div>📭</div>
                        <p>Таблица "person" существует, но не содержит данных</p>
                    </div>
                <?php else: ?>
                    <div class="empty-table">
                        <div>⚠️</div>
                        <p>Таблица "person" не найдена в базе данных "praktika"</p>
                        <p style="margin-top: 10px; font-size: 14px;">
                            Проверьте, что таблица существует и имеет правильное название
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="footer">
            <a href="index.php" class="home-button">На главную</a>
            <div class="footer-text">
                Вернуться на главную страницу
            </div>
        </div>
    </div>
    
    <!-- Модальное окно для добавления записи -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Добавить новую запись</h3>
                <button class="close-modal" onclick="closeAddModal()">&times;</button>
            </div>
            <form id="addForm" method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                <input type="hidden" name="action" value="add">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php
                    $result->data_seek(0);
                    $sampleRow = $result->fetch_assoc();
                    foreach ($sampleRow as $field => $value):
                        if ($field == 'ID' || $field == 'id') continue;
                        $displayName = $fieldTranslations[$field] ?? $field;
                    ?>
                    <div class="form-group">
                        <label for="add_<?php echo $field; ?>"><?php echo htmlspecialchars($displayName); ?></label>
                        <input type="text" id="add_<?php echo $field; ?>" name="<?php echo $field; ?>" 
                               placeholder="Введите <?php echo htmlspecialchars($displayName); ?>" required>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="form-group">
                        <label for="add_name">Название кабинета</label>
                        <input type="text" id="add_name" name="name" placeholder="Введите название кабинета" required>
                    </div>
                    <div class="form-group">
                        <label for="add_number">Номер кабинета</label>
                        <input type="text" id="add_number" name="number" placeholder="Введите номер кабинета" required>
                    </div>
                <?php endif; ?>
                <div class="form-actions">
                    <button type="button" class="btn-modal-cancel" onclick="closeAddModal()">Отмена</button>
                    <button type="submit" class="btn-modal-submit">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Модальное окно подтверждения удаления -->
    <div id="deleteModal" class="modal confirmation-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>🗑️ Удаление записи</h3>
                <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="confirmation-text">
                Вы уверены, что хотите удалить эту запись? Это действие нельзя отменить.
            </div>
            <div class="form-actions">
                <button type="button" class="btn-modal-cancel" onclick="closeDeleteModal()">Отмена</button>
                <a id="confirmDeleteBtn" class="btn btn-delete">Удалить</a>
            </div>
        </div>
    </div>
    
    <script>
        let currentEditingCell = null;
        let currentEditingField = null;
        
        // Функция начала редактирования ячейки
        function startEdit(cell, fieldName) {
            // Если поле ID - не редактируем
            if (fieldName === 'ID' || fieldName === 'id') {
                return;
            }
            
            const rowId = cell.dataset.id;
            
            // Если уже редактируем другую ячейку, сначала отменяем её
            if (currentEditingCell && currentEditingCell !== cell) {
                cancelAllEdits(rowId);
            }
            
            const textSpan = cell.querySelector('.cell-value');
            const form = cell.querySelector('.edit-form');
            const input = form.querySelector('.edit-input');
            const actionsDiv = form.querySelector('.edit-actions');
            const deleteButton = cell.closest('tr').querySelector('.btn-delete');
            
            // Настраиваем интерфейс
            textSpan.style.display = 'none';
            form.style.display = 'block';
            actionsDiv.style.display = 'flex';
            input.focus();
            input.select();
            
            // Скрываем кнопку удаления в этой строке
            if (deleteButton) {
                deleteButton.style.display = 'none';
            }
            
            // Сохраняем ссылки на текущие редактируемые элементы
            currentEditingCell = cell;
            currentEditingField = fieldName;
        }
        
        // Функция валидации формы
        function validateEdit(form, event) {
            event.preventDefault();
            const input = form.querySelector('.edit-input');
            if (!input.value.trim()) {
                alert('Поле не может быть пустым!');
                input.focus();
                return false;
            }
            
            // Отправляем форму
            form.submit();
            return true;
        }
        
        // Обработка потери фокуса
        function handleBlur(event, input, rowId, fieldName) {
            // Даем небольшую задержку, чтобы можно было нажать на кнопки
            setTimeout(() => {
                const activeElement = document.activeElement;
                // Если активный элемент не кнопка сохранения или отмены
                if (activeElement && 
                    !activeElement.classList.contains('btn-save') && 
                    !activeElement.classList.contains('btn-cancel')) {
                    cancelAllEdits(rowId);
                }
            }, 200);
        }
        
        // Обработка нажатия клавиш при редактировании
        function handleKeyPress(event, input, rowId, fieldName) {
            if (event.key === 'Enter') {
                // Сохраняем при нажатии Enter
                event.preventDefault();
                const form = input.closest('.edit-form');
                if (form) {
                    const saveButton = form.querySelector('.btn-save');
                    if (saveButton) {
                        saveButton.click();
                    }
                }
            } else if (event.key === 'Escape') {
                // Отменяем при нажатии Escape
                event.preventDefault();
                cancelAllEdits(rowId);
            }
        }
        
        // Функция отмены всех редактирований в строке
        function cancelAllEdits(rowId) {
            const row = document.getElementById('row_' + rowId);
            if (!row) return;
            
            // Скрываем все формы в этой строке
            const forms = row.querySelectorAll('.edit-form');
            forms.forEach(form => {
                form.style.display = 'none';
                const actionsDiv = form.querySelector('.edit-actions');
                if (actionsDiv) {
                    actionsDiv.style.display = 'none';
                }
            });
            
            // Показываем все значения
            const values = row.querySelectorAll('.cell-value');
            values.forEach(value => {
                value.style.display = 'inline';
            });
            
            // Показываем кнопку удаления
            const deleteButton = row.querySelector('.btn-delete');
            if (deleteButton) {
                deleteButton.style.display = 'block';
            }
            
            currentEditingCell = null;
            currentEditingField = null;
        }
        
        // Функции для работы с модальными окнами
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        function confirmDelete(id) {
            document.getElementById('confirmDeleteBtn').href = `?delete_id=${id}`;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Закрытие модальных окон при клике вне их
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
        
        // Обработка отправки формы добавления
        document.getElementById('addForm')?.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.style.borderColor = '#e74c3c';
                } else {
                    input.style.borderColor = '#e0e0e0';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Пожалуйста, заполните все обязательные поля!');
            }
        });
        
        // Двойной клик для редактирования
        document.addEventListener('dblclick', function(e) {
            if (e.target.classList.contains('editable-cell') || 
                e.target.classList.contains('cell-value')) {
                const cell = e.target.classList.contains('editable-cell') ? 
                    e.target : e.target.closest('.editable-cell');
                const fieldName = cell.dataset.field;
                startEdit(cell, fieldName);
            }
        });
    </script>
    
    <?php
    // Закрываем соединение
    if (isset($mysqli)) {
        $mysqli->close();
    }
    ?>
</body>
</html>