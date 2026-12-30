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
 * Spravuje dynamické filtrovanie, triedenie a počítadlo vozidiel v katalógu.
 */
class CatalogFilterManager {
    constructor(gridElement) {
        this.grid = gridElement;
        this.cards = Array.from(this.grid.querySelectorAll('.car-card'));
        this.searchInput = document.getElementById('filter-search');
        this.transmissionSelect = document.getElementById('filter-transmission');
        this.maxPriceInput = document.getElementById('filter-max-price');
        this.minSeatsSelect = document.getElementById('filter-min-seats');
        this.sortSelect = document.getElementById('catalog-sort');
        this.resetButton = document.getElementById('filter-reset');
        this.resultsCount = document.getElementById('catalog-results-count');
        this.emptyState = this.createEmptyStateElement();
        this.categorySelect = document.getElementById('filter-category');

        this.grid.insertAdjacentElement('afterend', this.emptyState);
        this.populateTransmissionOptions();
        this.bindEvents();
        this.applyFiltersAndSort();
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
        text.textContent = 'Skúste upraviť cenový strop, typ prevodovky alebo resetovať filtre.';

        const resetBtn = document.createElement('button');
        resetBtn.type = 'button';
        resetBtn.className = 'btn-dark';
        resetBtn.textContent = 'Zobraziť všetky vozidlá';
        resetBtn.addEventListener('click', () => this.resetFilters());

        box.append(title, text, resetBtn);
        return box;
    }

    /**
     * Dynamicky naplní select prevodoviek unikátnymi hodnotami z načítaných kariet.
     */
    populateTransmissionOptions() {
        if (!this.transmissionSelect) {
            return;
        }
        const transmissions = new Set();
        this.cards.forEach((card) => {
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
     * Pripojí poslucháčov používateľských udalostí na všetky ovládacie prvky.
     */
    bindEvents() {
        const inputs = [
            this.searchInput,
            this.maxPriceInput,
        ];
        inputs.forEach((input) => {
            if (input) {
                input.addEventListener('input', () => this.applyFiltersAndSort());
            }
        });

        const selects = [
            this.transmissionSelect,
            this.minSeatsSelect,
            this.sortSelect,
            this.categorySelect
        ];
        selects.forEach((select) => {
            if (select) {
                select.addEventListener('change', () => this.applyFiltersAndSort());
            }
        });

        if (this.resetButton) {
            this.resetButton.addEventListener('click', () => this.resetFilters());
        }
    }

    /**
     * Získa aktuálne nastavené kritériá z formulára.
     *
     * @returns {Object}
     */
    getCriteria() {
        return {
            query: (this.searchInput?.value || '').trim().toLowerCase(),
            transmission: this.transmissionSelect?.value || '',
            maxPrice: parseFloat(this.maxPriceInput?.value || ''),
            minSeats: parseInt(this.minSeatsSelect?.value || '0', 10),
            sortBy: this.sortSelect?.value || 'default',
            category: this.categorySelect?.value || ''
        };
    }

    /**
     * Vyhodnotí, či karta vozidla spĺňa zadané kritériá.
     *
     * @param {HTMLElement} card
     * @param {Object} criteria
     * @returns {boolean}
     */
    matchesFilters(card, criteria) {
        const title = (card.dataset.title || '').toLowerCase();
        const feature = (card.dataset.feature || '').toLowerCase();
        const transmission = card.dataset.transmission || '';
        const category = card.dataset.category || '';
        const price = parseFloat(card.dataset.price || '0');
        const seats = parseInt(card.dataset.seats || '0', 10);

        if (criteria.query !== '' && !title.includes(criteria.query) && !feature.includes(criteria.query)) {
            return false;
        }
        if (criteria.transmission !== '' && transmission !== criteria.transmission) {
            return false;
        }
        if (criteria.category !== '' && category !== criteria.category) {
            return false;
        }
        if (!Number.isNaN(criteria.maxPrice) && price > criteria.maxPrice) {
            return false;
        }

        return !(criteria.minSeats > 0 && seats < criteria.minSeats);
    }

    /**
     * Zoradí pole kariet podľa zvoleného pravidla.
     *
     * @param {HTMLElement[]} cards
     * @param {string} sortBy
     * @returns {HTMLElement[]}
     */
    sortCards(cards, sortBy) {
        const sorted = [...cards];
        switch (sortBy) {
            case 'price-asc':
                sorted.sort((a, b) => parseFloat(a.dataset.price) - parseFloat(b.dataset.price));
                break;
            case 'price-desc':
                sorted.sort((a, b) => parseFloat(b.dataset.price) - parseFloat(a.dataset.price));
                break;
            case 'mileage-asc':
                sorted.sort((a, b) => parseInt(a.dataset.mileage, 10) - parseInt(b.dataset.mileage, 10));
                break;
            case 'title-asc':
                sorted.sort((a, b) => a.dataset.title.localeCompare(b.dataset.title, 'sk'));
                break;
            default:
                break;
        }
        return sorted;
    }

    /**
     * Aplikuje filtre, zoradí karty a aktualizuje DOM mriežky aj počítadlo.
     */
    applyFiltersAndSort() {
        const criteria = this.getCriteria();
        const orderedCards = this.sortCards(this.cards, criteria.sortBy);
        let visibleCount = 0;

        orderedCards.forEach((card) => {
            const isVisible = this.matchesFilters(card, criteria);
            card.hidden = !isVisible;
            if (isVisible) {
                visibleCount += 1;
            }
            this.grid.appendChild(card);
        });

        this.updateResultsCounter(visibleCount, this.cards.length);
        this.emptyState.hidden = visibleCount > 0;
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
     * Obnoví predvolené hodnoty všetkých filtrov a triedenia.
     */
    resetFilters() {
        if (this.searchInput) {
            this.searchInput.value = '';
        }
        if (this.transmissionSelect) {
            this.transmissionSelect.value = '';
        }
        if (this.categorySelect) {
            this.categorySelect.value = '';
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

        this.applyFiltersAndSort();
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
}

document.addEventListener('DOMContentLoaded', initCarentApp);
