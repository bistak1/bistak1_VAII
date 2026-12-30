'use strict';

/**
 * Formátuje číselnú sumu na slovenský formát meny (napr. 258,00 €).
 *
 * @param {number} amount
 * @returns {string}
 */
function formatCurrency(amount) {
    return `${amount.toFixed(2).replace('.', ',')} €`;
}

/**
 * Prevedie ISO dátum (YYYY-MM-DD) na slovenský zápis (DD. MM. YYYY).
 *
 * @param {string} isoDate
 * @returns {string}
 */
function formatSlovakDate(isoDate) {
    if (!isoDate) {
        return 'Neuvedený';
    }
    const parts = isoDate.split('-');
    if (parts.length !== 3) {
        return isoDate;
    }
    const year = parts[0];
    const month = parts[1];
    const day = parts[2];
    return `${day}. ${month}. ${year}`;
}

/**
 * Pripočíta zadaný počet dní k ISO dátumu a vráti výsledný ISO dátum.
 *
 * @param {string} isoDate
 * @param {number} days
 * @returns {string}
 */
function addDaysToIsoDate(isoDate, days) {
    if (!isoDate || Number.isNaN(days) || days < 1) {
        return '';
    }
    const date = new Date(`${isoDate}T00:00:00`);
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    date.setDate(date.getDate() + days);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

/**
 * Spravuje asynchrónne (AJAX) filtrovanie, triedenie a vykresľovanie vozidiel v katalógu.
 */
class CatalogFilterManager {
    constructor(gridElement) {
        this.grid = gridElement;
        this.filterUrl = this.grid.dataset.filterUrl || '';
        this.initialCards = Array.from(this.grid.querySelectorAll('.car-card'));
        this.searchInput = document.getElementById('filter-search');
        this.categorySelect = document.getElementById('filter-category');
        this.transmissionSelect = document.getElementById('filter-transmission');
        this.maxPriceInput = document.getElementById('filter-max-price');
        this.minSeatsSelect = document.getElementById('filter-min-seats');
        this.sortSelect = document.getElementById('catalog-sort');
        this.resetButton = document.getElementById('filter-reset');
        this.resultsCount = document.getElementById('catalog-results-count');
        this.emptyState = this.createEmptyStateElement();
        this.debounceTimer = null;
        this.requestCounter = 0;

        this.grid.insertAdjacentElement('afterend', this.emptyState);
        this.populateTransmissionOptions();
        this.bindEvents();
    }

    /**
     * Vytvorí DOM element pre zobrazenie prázdneho výsledku filtrovania.
     *
     * @returns {HTMLElement}
     */
    createEmptyStateElement() {
        const box = document.createElement('div');
        box.className = 'empty-state';
        box.hidden = true;

        const title = document.createElement('h3');
        title.textContent = 'Žiadne vozidlo nezodpovedá zadaným filtrom';

        const text = document.createElement('p');
        text.textContent = 'Skúste upraviť cenový strop, kategóriu alebo resetovať filtre.';

        const resetBtn = document.createElement('button');
        resetBtn.type = 'button';
        resetBtn.className = 'btn-dark';
        resetBtn.textContent = 'Zobraziť všetky vozidlá';
        resetBtn.addEventListener('click', () => this.resetFilters());

        box.append(title, text, resetBtn);
        return box;
    }

    /**
     * Naplní select prevodoviek unikátnymi hodnotami z počiatočných kariet.
     */
    populateTransmissionOptions() {
        if (!this.transmissionSelect) {
            return;
        }
        const transmissions = new Set();
        this.initialCards.forEach((card) => {
            const value = (card.dataset.transmission || '').trim();
            if (value !== '') {
                transmissions.add(value);
            }
        });

        Array.from(transmissions)
            .sort((a, b) => a.localeCompare(b, 'sk'))
            .forEach((transmission) => {
                const option = document.createElement('option');
                option.value = transmission;
                option.textContent = transmission;
                this.transmissionSelect.appendChild(option);
            });
    }

    /**
     * Pripojí poslucháčov udalostí (písanie s debounce 250 ms, výber okamžite).
     */
    bindEvents() {
        const inputs = [this.searchInput, this.maxPriceInput];
        inputs.forEach((input) => {
            if (input) {
                input.addEventListener('input', () => this.scheduleFetch());
            }
        });

        const selects = [
            this.categorySelect,
            this.transmissionSelect,
            this.minSeatsSelect,
            this.sortSelect,
        ];
        selects.forEach((select) => {
            if (select) {
                select.addEventListener('change', () => this.fetchFilteredCars());
            }
        });

        if (this.resetButton) {
            this.resetButton.addEventListener('click', () => this.resetFilters());
        }
    }

    /**
     * Odloží odoslanie AJAX požiadavky o 250 ms pri rýchlom písaní do textového poľa.
     */
    scheduleFetch() {
        window.clearTimeout(this.debounceTimer);
        this.debounceTimer = window.setTimeout(() => {
            this.fetchFilteredCars();
        }, 250);
    }

    /**
     * Poskladá cieľovú URL s GET parametrami filtrov a odošle AJAX požiadavku na server.
     */
    async fetchFilteredCars() {
        if (!this.filterUrl) {
            return;
        }

        const currentRequest = ++this.requestCounter;
        const url = new URL(this.filterUrl, window.location.origin);

        const query = (this.searchInput?.value || '').trim();
        const category = this.categorySelect?.value || '';
        const transmission = this.transmissionSelect?.value || '';
        const maxPrice = (this.maxPriceInput?.value || '').trim();
        const minSeats = this.minSeatsSelect?.value || '0';
        const sort = this.sortSelect?.value || 'default';

        if (query !== '') {
            url.searchParams.set('query', query);
        }
        if (category !== '') {
            url.searchParams.set('category', category);
        }
        if (transmission !== '') {
            url.searchParams.set('transmission', transmission);
        }
        if (maxPrice !== '') {
            url.searchParams.set('maxPrice', maxPrice);
        }
        if (parseInt(minSeats, 10) > 0) {
            url.searchParams.set('minSeats', minSeats);
        }
        if (sort !== 'default') {
            url.searchParams.set('sort', sort);
        }

        if (this.resultsCount) {
            this.resultsCount.textContent = 'Načítavam vozidlá...';
        }

        try {
            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                if (this.resultsCount) {
                    this.resultsCount.textContent = 'Nepodarilo sa načítať vozidlá.';
                }
                return;
            }

            const data = await response.json();

            // Ignoruje staršiu odpoveď, ak medzitým používateľ zmenil filter znova
            if (currentRequest !== this.requestCounter) {
                return;
            }

            this.renderCars(data);
        } catch (error) {
            if (this.resultsCount) {
                this.resultsCount.textContent = 'Chyba pri načítaní vozidiel zo servera.';
            }
        }
    }

    /**
     * Vykreslí karty vozidiel z JSON odpovede priamo do DOM bez použitia innerHTML.
     *
     * @param {Object} data
     */
    renderCars(data) {
        const cars = Array.isArray(data.cars) ? data.cars : [];
        const fragment = document.createDocumentFragment();

        cars.forEach((car) => {
            fragment.appendChild(this.buildCarCard(car, Boolean(data.isLoggedIn), Boolean(data.isAdmin)));
        });

        this.grid.replaceChildren(fragment);
        this.updateResultsCounter(cars.length, Number(data.total || 0));
        this.emptyState.hidden = cars.length > 0;
    }

    /**
     * Vytvorí DOM štruktúru jednej karty vozidla z JSON objektu.
     *
     * @param {Object} car
     * @param {boolean} isLoggedIn
     * @param {boolean} isAdmin
     * @returns {HTMLElement}
     */
    buildCarCard(car, isLoggedIn, isAdmin) {
        const article = document.createElement('article');
        article.className = 'car-card';

        const imageWrapper = document.createElement('div');
        imageWrapper.className = 'car-image-wrapper';

        const img = document.createElement('img');
        img.src = car.image;
        img.alt = car.title;
        img.className = 'car-image';
        imageWrapper.appendChild(img);

        const body = document.createElement('div');
        body.className = 'car-body';

        const title = document.createElement('h2');
        title.className = 'car-title';
        title.textContent = car.title;

        const category = document.createElement('p');
        category.className = 'car-category';
        category.textContent = car.category;

        const price = document.createElement('p');
        price.className = 'car-price';
        const priceSpan = document.createElement('span');
        priceSpan.textContent = '/ deň';
        price.append(document.createTextNode(`${formatCurrency(Number(car.price))} `), priceSpan);

        const specs = document.createElement('ul');
        specs.className = 'car-specs';

        const mileageText = `${Number(car.mileage).toLocaleString('sk-SK')} km`;
        const specItems = [
            { icon: '⏱', text: mileageText },
            { icon: '⚙', text: car.transmission },
            { icon: '👥', text: `${car.seats} osôb` },
            { icon: '🏁', text: car.feature },
        ];

        specItems.forEach((spec) => {
            const li = document.createElement('li');
            const iconSpan = document.createElement('span');
            iconSpan.textContent = spec.icon;
            li.append(iconSpan, document.createTextNode(` ${spec.text}`));
            specs.appendChild(li);
        });

        const actions = document.createElement('div');
        actions.className = 'card-actions';

        const reserveLink = document.createElement('a');
        reserveLink.href = car.reserveUrl;
        reserveLink.className = 'btn-card btn-card-active';
        reserveLink.textContent = isLoggedIn ? 'Rezervovať' : 'Prihlásiť sa a rezervovať';
        actions.appendChild(reserveLink);

        if (isAdmin && car.editUrl && car.deleteUrl) {
            const editLink = document.createElement('a');
            editLink.href = car.editUrl;
            editLink.className = 'btn-card';
            editLink.textContent = 'Upraviť';

            const deleteLink = document.createElement('a');
            deleteLink.href = car.deleteUrl;
            deleteLink.className = 'btn-card btn-danger-card';
            deleteLink.textContent = 'Vymazať';
            deleteLink.addEventListener('click', (event) => {
                if (!window.confirm('Naozaj chcete vymazať toto vozidlo?')) {
                    event.preventDefault();
                }
            });

            actions.append(editLink, deleteLink);
        }

        body.append(title, category, price, specs, actions);
        article.append(imageWrapper, body);
        return article;
    }

    /**
     * Aktualizuje text s počtom zobrazených vozidiel.
     *
     * @param {number} visibleCount
     * @param {number} totalCount
     */
    updateResultsCounter(visibleCount, totalCount) {
        if (!this.resultsCount) {
            return;
        }
        if (visibleCount === totalCount) {
            this.resultsCount.textContent = `${totalCount} vozidiel v ponuke`;
        } else {
            this.resultsCount.textContent = `Zobrazených ${visibleCount} z ${totalCount} vozidiel`;
        }
    }

    /**
     * Obnoví predvolené hodnoty všetkých filtrov a načíta všetky vozidlá zo servera.
     */
    resetFilters() {
        if (this.searchInput) {
            this.searchInput.value = '';
        }
        if (this.categorySelect) {
            this.categorySelect.value = '';
        }
        if (this.transmissionSelect) {
            this.transmissionSelect.value = '';
        }
        if (this.maxPriceInput) {
            this.maxPriceInput.value = '';
        }
        if (this.minSeatsSelect) {
            this.minSeatsSelect.value = '0';
        }
        if (this.sortSelect) {
            this.sortSelect.value = 'default';
        }

        this.fetchFilteredCars();
    }
}

/**
 * Zabezpečuje živý výpočet ceny, dátumu vrátenia a priebežnú validáciu rezervácie.
 */
class ReservationCalculator {
    constructor(formElement) {
        this.form = formElement;
        this.carSelect = this.form.querySelector('#car');
        this.dateInput = this.form.querySelector('#date');
        this.daysInput = this.form.querySelector('#days');
        this.customerInput = this.form.querySelector('#customer');
        this.emailInput = this.form.querySelector('#email');
        this.phoneInput = this.form.querySelector('#phone');
        this.summaryContainer = document.getElementById('reservation-summary');
        this.quickDayButtons = Array.from(this.form.querySelectorAll('.btn-chip[data-days]'));

        this.bindEvents();
        this.syncQuickDayButtons();
        this.updateSummary();
    }

    /**
     * Pripojí udalosti na vstupy formulára, rýchle tlačidlá a odoslanie.
     */
    bindEvents() {
        const calcTriggers = [this.carSelect, this.dateInput, this.daysInput];
        calcTriggers.forEach((field) => {
            if (!field) {
                return;
            }
            field.addEventListener('change', () => {
                this.syncQuickDayButtons();
                this.validateField(field);
                this.updateSummary();
            });
            field.addEventListener('input', () => {
                this.syncQuickDayButtons();
                this.updateSummary();
            });
        });

        const validatedFields = [this.customerInput, this.emailInput, this.phoneInput];
        validatedFields.forEach((field) => {
            if (field) {
                field.addEventListener('blur', () => this.validateField(field));
                field.addEventListener('input', () => this.validateField(field));
            }
        });

        this.quickDayButtons.forEach((button) => {
            button.addEventListener('click', (event) => this.handleQuickDaysClick(event));
        });

        this.form.addEventListener('submit', (event) => this.handleSubmit(event));
    }

    /**
     * Nastaví počet dní po kliknutí na rýchlu predvoľbu (napr. víkend, týždeň).
     *
     * @param {MouseEvent} event
     */
    handleQuickDaysClick(event) {
        const button = event.currentTarget;
        const days = parseInt(button.dataset.days || '1', 10);
        if (this.daysInput && !Number.isNaN(days)) {
            this.daysInput.value = String(days);
            this.syncQuickDayButtons();
            this.validateField(this.daysInput);
            this.updateSummary();
        }
    }

    /**
     * Zvýrazní tlačidlo rýchlej voľby, ak zodpovedá aktuálnemu počtu dní.
     */
    syncQuickDayButtons() {
        const currentDays = parseInt(this.daysInput?.value || '0', 10);
        this.quickDayButtons.forEach((button) => {
            const btnDays = parseInt(button.dataset.days || '0', 10);
            button.classList.toggle('btn-chip-active', btnDays === currentDays);
        });
    }

    /**
     * Načíta názov a dennú sadzbu práve zvoleného vozidla z data-atribútov.
     *
     * @returns {{title: string, dailyPrice: number}}
     */
    getSelectedCarData() {
        const selectedOption = this.carSelect?.options[this.carSelect.selectedIndex];
        if (!selectedOption) {
            return { title: 'Nevybrané vozidlo', dailyPrice: 0 };
        }
        return {
            title: selectedOption.dataset.title || selectedOption.textContent.trim(),
            dailyPrice: parseFloat(selectedOption.dataset.price || '0'),
        };
    }

    /**
     * Vykreslí aktuálny súhrn rezervácie priamo do DOM bez použitia innerHTML.
     */
    updateSummary() {
        if (!this.summaryContainer) {
            return;
        }
        const carData = this.getSelectedCarData();
        const pickupDate = this.dateInput?.value || '';
        const days = Math.max(0, parseInt(this.daysInput?.value || '0', 10) || 0);
        const returnDate = addDaysToIsoDate(pickupDate, days);
        const totalPrice = carData.dailyPrice * days;

        const heading = document.createElement('h3');
        heading.textContent = 'Priebežný súhrn rezervácie';

        const grid = document.createElement('div');
        grid.className = 'summary-grid';

        const items = [
            { label: 'Vybrané vozidlo', value: carData.title },
            { label: 'Denná sadzba', value: `${formatCurrency(carData.dailyPrice)} / deň` },
            {
                label: 'Termín prenájmu',
                value: returnDate
                    ? `${formatSlovakDate(pickupDate)} – ${formatSlovakDate(returnDate)}`
                    : formatSlovakDate(pickupDate),
            },
            { label: 'Dĺžka prenájmu', value: `${days} dní` },
        ];

        items.forEach((item) => {
            const cell = document.createElement('div');
            cell.className = 'summary-item';

            const labelEl = document.createElement('span');
            labelEl.textContent = item.label;

            const valueEl = document.createElement('strong');
            valueEl.textContent = item.value;

            cell.append(labelEl, valueEl);
            grid.appendChild(cell);
        });

        const totalRow = document.createElement('div');
        totalRow.className = 'summary-total';

        const totalLabel = document.createElement('span');
        totalLabel.textContent = 'Celková cena prenájmu';

        const totalValue = document.createElement('strong');
        totalValue.textContent = formatCurrency(totalPrice);

        totalRow.append(totalLabel, totalValue);
        this.summaryContainer.replaceChildren(heading, grid, totalRow);
    }

    /**
     * Validuje konkrétne pole formulára a aktualizuje vizuálnu spätnú väzbu.
     *
     * @param {HTMLInputElement|HTMLSelectElement|null} field
     * @returns {boolean}
     */
    validateField(field) {
        if (!field) {
            return true;
        }
        const value = (field.value || '').trim();
        let errorMessage = '';
        let isWarning = false;

        if (field === this.customerInput && value.length > 0 && value.length < 3) {
            errorMessage = 'Zadajte aspoň 3 znaky pre meno a priezvisko.';
        } else if (field === this.emailInput && value !== '') {
            const emailRegex = /^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/;
            if (!emailRegex.test(value)) {
                errorMessage = 'Zadajte e-mail vrátane domény (napr. meno@domena.sk).';
            }
        } else if (field === this.phoneInput && value !== '') {
            const digitsOnly = value.replace(/\D/g, '');
            if (digitsOnly.length < 9 || !/^\+?[0-9\s-]+$/.test(value)) {
                errorMessage = 'Telefónne číslo musí obsahovať aspoň 9 číslic.';
            }
        } else if (field === this.daysInput) {
            const days = parseInt(value, 10);
            if (Number.isNaN(days) || days < 1 || days > 365) {
                errorMessage = 'Počet dní prenájmu musí byť v rozsahu 1 až 365.';
            }
        } else if (field === this.dateInput && value !== '') {
            const todayIso = new Date().toISOString().split('T')[0];
            const idValue = (this.form.querySelector('input[name="id"]')?.value || '').trim();
            const isEdit = idValue !== '';

            if (value < todayIso) {
                if (isEdit) {
                    errorMessage = 'Upozornenie: zvolený dátum vyzdvihnutia je v minulosti.';
                    isWarning = true;
                } else {
                    errorMessage = 'Novú rezerváciu nie je možné vytvoriť s dátumom v minulosti.';
                    isWarning = false;
                }
            }
        }

        this.setFieldFeedback(field, errorMessage, isWarning);
        return errorMessage === '' || isWarning;
    }

    /**
     * Zobrazí alebo odstráni správu pod vstupným poľom.
     *
     * @param {HTMLElement} field
     * @param {string} message
     * @param {boolean} isWarning
     */
    setFieldFeedback(field, message, isWarning) {
        const group = field.closest('.form-group');
        if (!group) {
            return;
        }
        let feedback = group.querySelector('.field-feedback');

        if (message === '') {
            field.classList.remove('input-error', 'input-warning');
            if (feedback) {
                feedback.remove();
            }
            return;
        }

        if (!feedback) {
            feedback = document.createElement('small');
            feedback.className = 'field-feedback';
            group.appendChild(feedback);
        }

        field.classList.toggle('input-error', !isWarning);
        field.classList.toggle('input-warning', isWarning);
        feedback.classList.toggle('feedback-warning', isWarning);
        feedback.textContent = message;
    }

    /**
     * Pred odoslaním formulára overí všetky kontrolované polia.
     *
     * @param {SubmitEvent} event
     */
    handleSubmit(event) {
        const fields = [
            this.customerInput,
            this.emailInput,
            this.phoneInput,
            this.daysInput,
            this.dateInput,
        ];
        const allValid = fields.every((field) => this.validateField(field));
        if (!allValid) {
            event.preventDefault();
        }
    }
}
/**
 * Zabezpečuje asynchrónnu (AJAX) zmenu stavu rezervácie priamo na karte pre administrátora.
 */
class ReservationStatusManager {
    constructor(selectElements) {
        this.selects = Array.from(selectElements);
        this.bindEvents();
    }

    bindEvents() {
        this.selects.forEach((select) => {
            select.addEventListener('change', () => this.handleStatusChange(select));
        });
    }

    /**
     * Odošle nový stav rezervácie na server cez fetch() a zobrazí spätnú väzbu.
     *
     * @param {HTMLSelectElement} select
     */
    async handleStatusChange(select) {
        const id = parseInt(select.dataset.id || '0', 10);
        const url = select.dataset.url || '';
        const prevStatus = select.dataset.prevStatus || '';
        const newStatus = select.value;
        const feedback = select.parentElement?.querySelector('.status-feedback');

        if (!id || !url) {
            return;
        }

        select.disabled = true;
        this.setFeedback(feedback, 'Ukladám...', '');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    id: id,
                    status: newStatus,
                }),
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                select.value = prevStatus;
                this.setFeedback(feedback, data.error || 'Nepodarilo sa uložiť stav.', 'is-error');
                return;
            }

            select.dataset.prevStatus = data.status;
            this.setFeedback(feedback, 'Uložené ✓', 'is-success');

            window.setTimeout(() => {
                if (feedback && feedback.textContent === 'Uložené ✓') {
                    this.setFeedback(feedback, '', '');
                }
            }, 2500);
        } catch (error) {
            select.value = prevStatus;
            this.setFeedback(feedback, 'Chyba spojenia so serverom.', 'is-error');
        } finally {
            select.disabled = false;
        }
    }

    /**
     * Aktualizuje stavovú správu pod roletkou.
     *
     * @param {HTMLElement|null|undefined} element
     * @param {string} message
     * @param {string} stateClass
     */
    setFeedback(element, message, stateClass) {
        if (!element) {
            return;
        }
        element.textContent = message;
        element.classList.remove('is-success', 'is-error');
        if (stateClass !== '') {
            element.classList.add(stateClass);
        }
    }
}

/**
 * Inicializuje príslušné JavaScript moduly podľa prvkov prítomných na aktuálnej stránke.
 */
function initCarentApp() {
    const catalogGrid = document.getElementById('catalog-car-grid');
    if (catalogGrid) {
        new CatalogFilterManager(catalogGrid);
    }

    const reservationForm = document.getElementById('reservation-form');
    if (reservationForm) {
        new ReservationCalculator(reservationForm);
    }

    const statusSelects = document.querySelectorAll('.status-select');
    if (statusSelects.length > 0) {
        new ReservationStatusManager(statusSelects);
    }
}

document.addEventListener('DOMContentLoaded', initCarentApp);
