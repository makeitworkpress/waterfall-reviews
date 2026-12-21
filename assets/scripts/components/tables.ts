/**
 * Handles our comparison table actions.
 */
import { ajax, claimElements, next } from '../utils';

class Tables {
    /** Whether the click listener of the document has been added. */
    private listening = false;

    /**
     * Sets up every table selection form within the scope that has not been set up yet.
     *
     * @param scope The element or document to search in.
     */
    public initialize(scope: ParentNode = document): void {
        // Prevent submitting of the default form.
        claimElements<HTMLFormElement>('.wfr-tables-form', scope).forEach((form) => {
            form.addEventListener('submit', (event) => event.preventDefault());
        });

        if (this.listening) {
            return;
        }

        this.listening = true;

        // Load a new table whenever a review is (de)selected.
        document.addEventListener('click', (event) => {
            const item = (event.target as HTMLElement | null)?.closest<HTMLElement>(
                '.wfr-tables-form li',
            );
            if (!item) {
                return;
            }

            if (!item.dataset.target) {
                return;
            }

            item.classList.toggle('active');
            this.loadTables(item);
        });
    }

    /**
     * Creates our table loader - upon changes it will load a new table.
     *
     * @param item The item initiating the action.
     */
    private loadTables(item: HTMLElement): void {
        const form = item.closest<HTMLElement>('.wfr-tables-form');
        if (!form) {
            return;
        }

        // The selection is kept per form, so multiple tables on a page do not interfere.
        const reviews = Array.from(form.querySelectorAll<HTMLElement>('li.active'))
            .map((element) => element.dataset.target ?? '')
            .filter((id) => id !== '');

        const view = next(form, '.wfr-tables-view');

        // Each selection change starts a new request, so responses of earlier requests are ignored.
        const request = String(Number(form.dataset.request ?? 0) + 1);
        form.dataset.request = request;

        // A comparison needs at least two reviews, so a previous comparison is cleared.
        if (reviews.length < 2) {
            if (view) {
                view.innerHTML = '';
            }
            return;
        }

        void ajax({
            beforeSend: () => view?.classList.add('components-loading'),
            complete: () => view?.classList.remove('components-loading'),
            data: {
                action: 'load_tables',
                attributes: form.dataset.attributes,
                categories: form.dataset.categories,
                groups: form.dataset.groups,
                reviews,
                properties: form.dataset.properties,
                tags: form.dataset.tags,
                view: form.dataset.view,
                weight: form.dataset.weight,
            },
            success: (response) => {
                if (wfr.debug) {
                    console.log(response);
                }

                if (!response.success || form.dataset.request !== request) {
                    return;
                }

                // The view may have been replaced by an earlier response.
                const current = next(form, '.wfr-tables-view');
                if (!current) {
                    return;
                }

                const parsed = new DOMParser().parseFromString(response.data, 'text/html');
                const newView = parsed.querySelector('.wfr-tables-view');
                if (newView) {
                    current.outerHTML = newView.outerHTML;
                }
            },
        });
    }
}

export const tables = new Tables();
