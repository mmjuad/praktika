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
    'ID' => 'ID оргтехники',
    'TypeName' => 'Тип оргтехники',
    'Name' => 'Название техники',
    'CabinetNumber' => 'Номер кабинета',
    'PersonName' => 'Ответственный за оргтехнику',
    'Work' => 'Состояние'
];

// Обработка сохранения редактирования
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_edit'])) {
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    
    if ($field === 'CabinetNumber') {
        $sql = "UPDATE technik SET ID_Cabinet = ? WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $_POST['value'], $id);
        }
    } elseif ($field === 'TypeName') {
        $sql = "UPDATE technik SET ID_Type = ? WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $_POST['value'], $id);
        }
    } elseif ($field === 'PersonName') {
        $sql = "UPDATE technik SET ID_Person = ? WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $_POST['value'], $id);
        }
    } else {
        $sql = "UPDATE technik SET `$field` = ? WHERE id = ?";
        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("si", $_POST['value'], $id);
        }
    }
    
    if ($stmt) {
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
        $fields = ['ID_Type', 'Name', 'ID_Cabinet', 'ID_Person', 'Work'];
        $values = [];
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $values[] = $mysqli->real_escape_string($_POST[$field]);
            } else {
                $values[] = '';
            }
        }
        
        if (!empty($fields) && !empty($values)) {
            $placeholders = str_repeat('?,', count($fields) - 1) . '?';
            $sql = "INSERT INTO technik (" . implode(', ', $fields) . ") VALUES ($placeholders)";
            $stmt = $mysqli->prepare($sql);
            
            if ($stmt) {
                $types = str_repeat('s', count($values));
                $stmt->bind_param($types, ...$values);
                
                if ($stmt->execute()) {
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    echo "Ошибка при добавлении: " . $stmt->error;
                }
                $stmt->close();
            } else {
                echo "Ошибка подготовки запроса: " . $mysqli->error;
            }
        }
    }
}

// Обработка удаления записи
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_sql = "DELETE FROM technik WHERE id = ?";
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

// Запрос для получения данных из таблицы technik с JOIN для type, cabinet и person
$sql = "SELECT 
            t.ID,
            ty.Type as TypeName,
            t.Name,
            c.number as CabinetNumber,
            p.S_Name as PersonName,
            t.Work,
            t.ID_Type,
            t.ID_Cabinet,
            t.ID_Person
        FROM technik t
        LEFT JOIN cabinet c ON t.ID_Cabinet = c.ID
        LEFT JOIN type ty ON t.ID_Type = ty.ID
        LEFT JOIN person p ON t.ID_Person = p.ID";
$result = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Таблица Оргтехника</title>
    <link rel="stylesheet" href="styles/style.css">
    <style>
        .edit-select {
            width: 100%;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .edit-select:focus {
            outline: none;
            border-color: #4CAF50;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Таблица Оргтехника</h1>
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
                                $displayFields = ['ID', 'TypeName', 'Name', 'CabinetNumber', 'PersonName', 'Work'];
                                
                                foreach ($displayFields as $field) {
                                    $displayName = $fieldTranslations[$field] ?? $field;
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
                                    foreach ($displayFields as $field): 
                                        $value = $row[$field];
                                        $editField = $field;
                                        if ($field === 'CabinetNumber') {
                                            $editField = 'CabinetNumber';
                                        } elseif ($field === 'TypeName') {
                                            $editField = 'TypeName';
                                        } elseif ($field === 'PersonName') {
                                            $editField = 'PersonName';
                                        }
                                    ?>
                                        <td class="editable-cell" 
                                            data-id="<?php echo $rowId; ?>"
                                            data-field="<?php echo htmlspecialchars($editField); ?>"
                                            onclick="startEdit(this, '<?php echo htmlspecialchars($editField); ?>')">
                                            
                                            <?php if ($field === 'ID' || $field === 'id'): ?>
                                                <span class="cell-value"><?php echo htmlspecialchars($value); ?></span>
                                            <?php else: ?>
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
                                                    <input type="hidden" name="field" value="<?php echo htmlspecialchars($editField); ?>">
                                                    
                                                    <?php if ($field === 'CabinetNumber'): ?>
                                                        <?php
                                                        $cabinetQuery = $mysqli->query("SELECT ID, number FROM cabinet");
                                                        ?>
                                                        <select name="value" 
                                                                class="edit-select"
                                                                onkeypress="handleKeyPress(event, this, <?php echo $rowId; ?>, 'CabinetNumber')"
                                                                onblur="handleBlur(event, this, <?php echo $rowId; ?>, 'CabinetNumber')">
                                                            <option value="">Выберите кабинет</option>
                                                            <?php 
                                                            $cabinetQuery->data_seek(0);
                                                            while ($cabinet = $cabinetQuery->fetch_assoc()): 
                                                            ?>
                                                                <option value="<?php echo $cabinet['ID']; ?>"
                                                                        <?php if ($cabinet['ID'] == $row['ID_Cabinet']) echo 'selected'; ?>>
                                                                    <?php echo htmlspecialchars($cabinet['number']); ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                    <?php elseif ($field === 'TypeName'): ?>
                                                        <?php
                                                        $typeQuery = $mysqli->query("SELECT ID, Type FROM type");
                                                        ?>
                                                        <select name="value" 
                                                                class="edit-select"
                                                                onkeypress="handleKeyPress(event, this, <?php echo $rowId; ?>, 'TypeName')"
                                                                onblur="handleBlur(event, this, <?php echo $rowId; ?>, 'TypeName')">
                                                            <option value="">Выберите тип</option>
                                                            <?php 
                                                            $typeQuery->data_seek(0);
                                                            while ($type = $typeQuery->fetch_assoc()): 
                                                            ?>
                                                                <option value="<?php echo $type['ID']; ?>"
                                                                        <?php if ($type['ID'] == $row['ID_Type']) echo 'selected'; ?>>
                                                                    <?php echo htmlspecialchars($type['Type']); ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                    <?php elseif ($field === 'PersonName'): ?>
                                                        <?php
                                                        $personQuery = $mysqli->query("SELECT ID, S_Name FROM person");
                                                        ?>
                                                        <select name="value" 
                                                                class="edit-select"
                                                                onkeypress="handleKeyPress(event, this, <?php echo $rowId; ?>, 'PersonName')"
                                                                onblur="handleBlur(event, this, <?php echo $rowId; ?>, 'PersonName')">
                                                            <option value="">Выберите ответственного</option>
                                                            <?php 
                                                            $personQuery->data_seek(0);
                                                            while ($person = $personQuery->fetch_assoc()): 
                                                            ?>
                                                                <option value="<?php echo $person['ID']; ?>"
                                                                        <?php if ($person['ID'] == $row['ID_Person']) echo 'selected'; ?>>
                                                                    <?php echo htmlspecialchars($person['S_Name']); ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                    <?php else: ?>
                                                        <input type="text" 
                                                               name="value" 
                                                               class="edit-input" 
                                                               value="<?php echo htmlspecialchars($value); ?>"
                                                               onkeypress="handleKeyPress(event, this, <?php echo $rowId; ?>, '<?php echo htmlspecialchars($field); ?>')"
                                                               onblur="handleBlur(event, this, <?php echo $rowId; ?>, '<?php echo htmlspecialchars($field); ?>')">
                                                    <?php endif; ?>
                                                    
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
                        <p>Таблица "technik" существует, но не содержит данных</p>
                    </div>
                <?php else: ?>
                    <div class="empty-table">
                        <div>⚠️</div>
                        <p>Таблица "technik" не найдена в базе данных "praktika"</p>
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
                <?php 
                $addFields = [
                    'ID_Type' => 'Тип оргтехники',
                    'Name' => 'Название техники',
                    'ID_Cabinet' => 'Номер кабинета',
                    'ID_Person' => 'Ответственный за оргтехнику',
                    'Work' => 'Состояние'
                ];
                
                foreach ($addFields as $field => $label):
                ?>
                    <div class="form-group">
                        <label for="add_<?php echo $field; ?>"><?php echo htmlspecialchars($label); ?></label>
                        <?php if ($field === 'ID_Cabinet'): ?>
                            <?php
                            $cabinetQuery = $mysqli->query("SELECT ID, number FROM cabinet");
                            ?>
                            <select id="add_<?php echo $field; ?>" name="<?php echo $field; ?>" required>
                                <option value="">Выберите кабинет</option>
                                <?php 
                                $cabinetQuery->data_seek(0);
                                while ($cabinet = $cabinetQuery->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $cabinet['ID']; ?>">
                                        <?php echo htmlspecialchars($cabinet['number']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        <?php elseif ($field === 'ID_Type'): ?>
                            <?php
                            $typeQuery = $mysqli->query("SELECT ID, Type FROM type");
                            ?>
                            <select id="add_<?php echo $field; ?>" name="<?php echo $field; ?>" required>
                                <option value="">Выберите тип</option>
                                <?php 
                                $typeQuery->data_seek(0);
                                while ($type = $typeQuery->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $type['ID']; ?>">
                                        <?php echo htmlspecialchars($type['Type']); ?>
                                    </option>
                                <?php endwhile; ?>
                        <?php elseif ($field === 'ID_Person'): ?>
                            <?php
                            $personQuery = $mysqli->query("SELECT ID, S_Name FROM person");
                            ?>
                            <select id="add_<?php echo $field; ?>" name="<?php echo $field; ?>" required>
                                <option value="">Выберите ответственного</option>
                                <?php 
                                $personQuery->data_seek(0);
                                while ($person = $personQuery->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $person['ID']; ?>">
                                        <?php echo htmlspecialchars($person['S_Name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="add_<?php echo $field; ?>" name="<?php echo $field; ?>" 
                                   placeholder="Введите <?php echo htmlspecialchars($label); ?>" required>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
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
        
        function startEdit(cell, fieldName) {
            if (fieldName === 'ID' || fieldName === 'id') {
                return;
            }
            
            const rowId = cell.dataset.id;
            
            if (currentEditingCell && currentEditingCell !== cell) {
                cancelAllEdits(rowId);
            }
            
            const textSpan = cell.querySelector('.cell-value');
            const form = cell.querySelector('.edit-form');
            const input = form.querySelector('.edit-input, .edit-select');
            const actionsDiv = form.querySelector('.edit-actions');
            const deleteButton = cell.closest('tr').querySelector('.btn-delete');
            
            textSpan.style.display = 'none';
            form.style.display = 'block';
            actionsDiv.style.display = 'flex';
            
            if (input) {
                input.focus();
                if (input.tagName === 'INPUT') {
                    input.select();
                }
            }
            
            if (deleteButton) {
                deleteButton.style.display = 'none';
            }
            
            currentEditingCell = cell;
            currentEditingField = fieldName;
        }
        
        function validateEdit(form, event) {
            event.preventDefault();
            const input = form.querySelector('.edit-input, .edit-select');
            if (!input.value.trim()) {
                alert('Поле не может быть пустым!');
                input.focus();
                return false;
            }
            
            form.submit();
            return true;
        }
        
        function handleBlur(event, input, rowId, fieldName) {
            setTimeout(() => {
                const activeElement = document.activeElement;
                if (activeElement && 
                    !activeElement.classList.contains('btn-save') && 
                    !activeElement.classList.contains('btn-cancel') &&
                    !activeElement.classList.contains('edit-select') &&
                    !activeElement.classList.contains('edit-input')) {
                    cancelAllEdits(rowId);
                }
            }, 200);
        }
        
        function handleKeyPress(event, input, rowId, fieldName) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const form = input.closest('.edit-form');
                if (form) {
                    const saveButton = form.querySelector('.btn-save');
                    if (saveButton) {
                        saveButton.click();
                    }
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                cancelAllEdits(rowId);
            }
        }
        
        function cancelAllEdits(rowId) {
            const row = document.getElementById('row_' + rowId);
            if (!row) return;
            
            const forms = row.querySelectorAll('.edit-form');
            forms.forEach(form => {
                form.style.display = 'none';
                const actionsDiv = form.querySelector('.edit-actions');
                if (actionsDiv) {
                    actionsDiv.style.display = 'none';
                }
            });
            
            const values = row.querySelectorAll('.cell-value');
            values.forEach(value => {
                value.style.display = 'inline';
            });
            
            const deleteButton = row.querySelector('.btn-delete');
            if (deleteButton) {
                deleteButton.style.display = 'block';
            }
            
            currentEditingCell = null;
            currentEditingField = null;
        }
        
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
        
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
        
        document.getElementById('addForm')?.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required], select[required]');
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
    if (isset($mysqli)) {
        $mysqli->close();
    }
    ?>
</body>
</html>