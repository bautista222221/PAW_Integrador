document.addEventListener('DOMContentLoaded', () => {
    const lists = document.querySelectorAll('.sortable-list');
    
    lists.forEach(list => {
        let draggedItem = null;

        // Soporte para PC (Drag & Drop tradicional)
        list.addEventListener('dragstart', (e) => {
            const item = e.target.closest('.sortable-item');
            if (!item) return;
            draggedItem = item;
            item.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });

        list.addEventListener('dragend', (e) => {
            const item = e.target.closest('.sortable-item');
            if (item) {
                item.classList.remove('dragging');
            }
            draggedItem = null;
            actualizarOrdenInputs(list);
        });

        list.addEventListener('dragover', (e) => {
            e.preventDefault();
            const afterElement = getDragAfterElement(list, e.clientY);
            if (afterElement == null) {
                list.appendChild(draggedItem);
            } else {
                list.insertBefore(draggedItem, afterElement);
            }
        });
    });

    function getDragAfterElement(container, y) {
        const draggableElements = [...container.querySelectorAll('.sortable-item:not(.dragging)')];

        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function actualizarOrdenInputs(list) {
        const items = list.querySelectorAll('.sortable-item');
        items.forEach((item, index) => {
            const input = item.querySelector('.input-orden');
            if (input) {
                input.value = index + 1;
            }
        });
    }
});
