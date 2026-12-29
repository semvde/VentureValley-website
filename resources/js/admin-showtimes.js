window.addEventListener('DOMContentLoaded', init);

let rowIndex;
let addButton;
let timesContainer;
let rowTemplate;

function init() {
    addButton = document.querySelector('#show-times-add');
    timesContainer = document.querySelector('#show-times');
    rowTemplate = document.querySelector('#show-time-template');

    rowIndex = getNextRowIndex();
    timesContainer.querySelectorAll('.show-time-row').forEach(validateDays);

    addButton.addEventListener('click', () => {
        const row = createTimeRow();
        timesContainer.appendChild(row);
        validateDays(row);
        rowIndex++;
    })

    timesContainer.addEventListener('change', (e) => {
        if (e.target.closest('.show-time-days')) {
            validateDays(e.target.closest('.show-time-row'));
        }
    })

    timesContainer.addEventListener('click', (e) => {
        const removeButton = e.target.closest('.show-time-remove');
        if (removeButton) {
            const row = removeButton.closest('.show-time-row');
            const rows = timesContainer.querySelectorAll('.show-time-row');

            if (rows.length > 1 && row) {
                row.remove();
            }
        }
    })
}

// Na een validatiefout kunnen er gaten in de nummering zitten, dus tel verder vanaf het hoogste nummer
function getNextRowIndex() {
    const indexes = [...timesContainer.querySelectorAll('input[name$="[start_time]"]')]
        .map(input => Number(input.name.match(/\[(\d+)]/)[1]));

    return Math.max(-1, ...indexes) + 1;
}

// Een groep checkboxes kan niet 'required' zijn, dus controleer zelf of er minimaal één dag is gekozen
function validateDays(row) {
    const checkboxes = [...row.querySelectorAll('.show-time-days input')];
    const isValid = checkboxes.some(checkbox => checkbox.checked);

    checkboxes[0].setCustomValidity(isValid ? '' : 'Kies minimaal één dag.');
}

function createTimeRow() {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = rowTemplate.innerHTML.replaceAll('__INDEX__', rowIndex);

    return wrapper.firstElementChild;
}
