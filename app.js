const form = document.querySelector('#job-form');
const nameField = form.elements.customer_name;
const deviceField = form.elements.device_model;
const phone = form.elements.phone;
const estimate = form.elements.estimated_cost;
const advance = form.elements.advance_paid;

function amountInCents(value) {
    const [whole, decimal = ''] = value.split('.');
    return Number(whole) * 100 + Number(decimal.padEnd(2, '0'));
}

function validateText(field, label) {
    field.setCustomValidity(field.value !== '' && field.value.trim() === '' ? `Enter a ${label}.` : '');
}

function validateAmounts() {
    for (const field of [estimate, advance]) {
        field.setCustomValidity(field.validity.patternMismatch
            ? 'Enter an amount from 0 to 9,999,999.99, without commas.'
            : '');
    }
    if (estimate.validity.valid && advance.validity.valid
        && amountInCents(advance.value) > amountInCents(estimate.value)) {
        advance.setCustomValidity('Advance paid cannot exceed the estimated cost.');
    }
}

function validatePhone() {
    phone.setCustomValidity(phone.validity.patternMismatch ? 'Enter 11 digits starting with 03.' : '');
}

nameField.addEventListener('input', () => validateText(nameField, 'customer name'));
deviceField.addEventListener('input', () => validateText(deviceField, 'device model'));
phone.addEventListener('input', validatePhone);
estimate.addEventListener('input', validateAmounts);
advance.addEventListener('input', validateAmounts);

form.addEventListener('submit', (event) => {
    validateText(nameField, 'customer name');
    validateText(deviceField, 'device model');
    validatePhone();
    validateAmounts();
    if (!form.reportValidity()) {
        event.preventDefault();
    }
});

document.querySelector('[data-focus]')?.focus();

const searchForm = document.querySelector('#job-search');
if (searchForm) {
    const nameSearch = searchForm.elements.q;
    const results = document.querySelector('#job-search-results');
    const feedback = document.querySelector('#job-search-status');
    let timer;
    let pending;

    async function loadMatches() {
        const request = new AbortController();
        pending = request;
        const query = nameSearch.value.trim();
        const endpoint = new URL(searchForm.action);
        endpoint.searchParams.set('view', 'register');
        endpoint.searchParams.set('q', query);
        try {
            const response = await fetch(endpoint, { signal: request.signal });
            if (!response.ok) throw new Error('Search request failed');

            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const matches = html.querySelector('#job-search-results');
            if (request.signal.aborted) return;

            const count = matches.querySelector('.result-count').textContent;
            results.replaceChildren(...matches.childNodes);
            feedback.classList.add('visually-hidden');
            feedback.textContent = count;
            const address = new URL(window.location.href);
            if (query) {
                address.searchParams.set('q', query);
            } else {
                address.searchParams.delete('q');
            }
            window.history.replaceState(window.history.state, '', address);
        } catch (error) {
            if (request.signal.aborted) return;
            feedback.classList.remove('visually-hidden');
            feedback.textContent = 'Search could not update the list. Select Search to try again.';
        }
    }

    function scheduleSearch(delay) {
        clearTimeout(timer);
        pending?.abort();
        timer = setTimeout(loadMatches, delay);
    }

    nameSearch.addEventListener('input', (event) => {
        if (!event.isComposing) scheduleSearch(220);
    });
    nameSearch.addEventListener('compositionend', () => scheduleSearch(220));
    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();
        scheduleSearch(0);
    });
    document.querySelector('#clear-job-search').addEventListener('click', (event) => {
        event.preventDefault();
        nameSearch.value = '';
        nameSearch.focus();
        scheduleSearch(0);
    });
}
