/**
 * Handles our chart actions.
 */
import randomColor from 'randomcolor';
import { ajax, claimElements, hide, next, prev, readConfig, setHeight, show } from '../utils';
import type { ChartData, ChartPayload } from '../types';

function emptyPayload(): ChartPayload {
    const empty = (): ChartData => ({ labels: [], dataSet: { label: '', data: [] } });
    return { normal: empty(), weighted: empty() };
}

class Charts {
    /** Active Chart.js instances, keyed by container id. */
    private instances: Record<string, any> = {};

    /** Chart data, keyed by container id. */
    private data: Record<string, ChartPayload> = {};

    /**
     * The review ids a chart is limited to, keyed by container id. Set by the filter component,
     * so the chart keeps following the filter when another chart metric is selected.
     */
    private filtered: Record<string, number[]> = {};

    /**
     * Sets up every chart within the scope that has not been set up yet.
     *
     * @param scope The element or document to search in.
     */
    public initialize(scope: ParentNode = document): void {
        claimElements('.wfr-charts', scope).forEach((container) => this.setup(container));
    }

    /**
     * Draws the chart of a container, if its data is loaded, and listens to the data selector and the weight buttons.
     *
     * @param container The chart container.
     */
    private setup(container: HTMLElement): void {
        const canvas = container.querySelector<HTMLCanvasElement>('.wfr-charts-chart');
        const id = container.id;

        // Charts in the Elementor or block editor are rendered again, so the old instance is removed
        this.instances[id]?.destroy?.();

        this.data[id] = emptyPayload();
        this.instances[id] = false;

        // Draw the chart when the container has an id with data.
        const data = id ? readConfig<ChartPayload>(container, `chart${id}`) : undefined;

        if (data && canvas) {
            this.data[id] = data;
            this.renderChart(this.data[id].normal, canvas, id);

            if (this.data[id].weighted.dataSet.data.length > 0) {
                const weight = container.querySelector<HTMLElement>('.wfr-charts-weight');
                if (weight) {
                    show(weight);
                }
            }
        }

        // Draw a new chart whenever the selector changes.
        container
            .querySelectorAll<HTMLSelectElement>('.wfr-chart-selector select')
            .forEach((select) => {
                select.addEventListener('change', () => this.listener(select));
            });

        // Prevent submitting of the weight form.
        container.querySelectorAll<HTMLFormElement>('.wfr-charts-weight').forEach((form) => {
            form.addEventListener('submit', (event) => event.preventDefault());
        });

        // Select the normal (unweighted) chart.
        container.querySelectorAll<HTMLElement>('.wfr-charts-normal').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();

                if (!canvas) {
                    return;
                }

                button.classList.add('active');
                next(button, '.wfr-charts-weighted')?.classList.remove('active');
                this.renderChart(this.data[id].normal, canvas, id);
            });
        });

        // Select the weighted chart.
        container.querySelectorAll<HTMLElement>('.wfr-charts-weighted').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();

                if (!canvas) {
                    return;
                }

                button.classList.add('active');
                prev(button, '.wfr-charts-normal')?.classList.remove('active');
                this.renderChart(this.data[id].weighted, canvas, id);
            });
        });
    }

    /**
     * Creates our form listener - upon changes it will load a new chart.
     *
     * @param selector The select element defining the context of our chart.
     * @param posts    The filtered review ids, if the chart follows a filter.
     */
    public listener(selector: HTMLSelectElement | null, posts?: number[]): void {
        // A key should be defined.
        if (!selector || !selector.value) {
            return;
        }

        const container = selector.closest<HTMLElement>('.wfr-charts');
        const chartSelector = selector.closest<HTMLElement>('.wfr-chart-selector');
        if (!container) {
            return;
        }

        const canvas = container.querySelector<HTMLCanvasElement>('.wfr-charts-chart');
        const id = container.id;
        const weight = container.querySelector<HTMLElement>('.wfr-charts-weight');

        if (Array.isArray(posts)) {
            // Respect the reviews the chart itself is limited to.
            const own = (chartSelector?.dataset.include ?? '')
                .split(',')
                .map((post) => parseInt(post, 10))
                .filter((post) => post > 0);

            this.filtered[id] = posts.filter(
                (post) => Number.isInteger(post) && post > 0 && (own.length === 0 || own.includes(post)),
            );
        }

        const filtered = this.filtered[id];

        // Reset and hide the weighted display.
        if (weight) {
            weight.querySelector('.wfr-charts-normal')?.classList.add('active');
            weight.querySelector('.wfr-charts-weighted')?.classList.remove('active');
            hide(weight);
        }

        // Nothing matched the filter, so there is nothing to chart.
        if (filtered && filtered.length === 0) {
            this.data[id] = emptyPayload();
            if (canvas) {
                this.renderChart(this.data[id].normal, canvas, id);
            }
            return;
        }

        void ajax({
            beforeSend: () => {
                canvas?.closest('.wfr-charts-wrapper')?.classList.add('components-loading');
            },
            complete: () => {
                canvas?.closest('.wfr-charts-wrapper')?.classList.remove('components-loading');
            },
            data: {
                action: 'get_chart_data',
                categories: chartSelector?.dataset.categories,
                key: selector.value,
                include: filtered ? filtered.join(',') : chartSelector?.dataset.include,
                tags: chartSelector?.dataset.tags,
            },
            success: (response) => {
                if (wfr.debug) {
                    console.log(response);
                }

                if (!response.success) {
                    return;
                }

                this.data[id] = response.data;
                container.classList.add('wfr-charts-loaded');

                if (weight && this.data[id].weighted.dataSet.data.length > 0) {
                    show(weight);
                }

                if (canvas) {
                    this.renderChart(response.data.normal, canvas, id);
                }
            },
        });
    }

    /**
     * Displays the chart.
     *
     * @param data   The data object with unformatted data sets.
     * @param canvas The canvas to render the chart in.
     * @param id     The id of the rendered chart.
     */
    public renderChart(data: ChartData, canvas: HTMLCanvasElement, id: string): void {
        if (typeof data.dataSet === 'undefined') {
            return;
        }

        // Format our data set with random colors.
        const dataSet = {
            backgroundColor: [] as string[],
            barThickness: 30,
            data: [] as number[],
            label: data.dataSet.label,
        };

        // The colors and font can be set as Part Styles of the block, as css custom properties (see Charts::get_parts)
        const styles = getComputedStyle(canvas);
        const custom = (property: string) => styles.getPropertyValue(property).trim();
        const barColor = custom('--wfr-chart-bar-color');
        const textColor = custom('--wfr-chart-text-color') || undefined;
        const fontFamily = custom('--wfr-chart-font-family') || undefined;
        const fontSize = this.fontSize(custom('--wfr-chart-font-size'), canvas);
        const font = { fontColor: textColor, fontFamily, fontSize };

        for (const value of data.dataSet.data) {
            dataSet.backgroundColor.push(barColor || randomColor());
            dataSet.data.push(parseFloat(String(value)));
        }

        const dataSets = [dataSet];

        // Redefine the chart data if our chart already exists.
        const existing = this.instances[id];
        if (existing) {
            existing.data = { datasets: dataSets, labels: data.labels };
            existing.options.title.text = dataSet.label;
            existing.update();
            this.setChartHeight(dataSets, dataSet.barThickness, canvas);
            return;
        }

        // Set up the chart.
        this.instances[id] = new Chart(canvas, {
            data: {
                datasets: dataSets,
                labels: data.labels,
            },
            options: {
                legend: {
                    display: false,
                },
                title: {
                    display: true,
                    text: dataSet.label,
                    ...font,
                },
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    xAxes: [
                        {
                            ticks: {
                                beginAtZero: true,
                                ...font,
                            },
                        },
                    ],
                    yAxes: [
                        {
                            ticks: font,
                        },
                    ],
                },
            },
            type: 'horizontalBar',
        });

        this.setChartHeight(dataSets, dataSet.barThickness, canvas);
    }

    /**
     * Converts a css font size, such as 14px, 1.2rem or a clamp() of a fluid font size, into pixels for the chart.
     *
     * @param size   The css font size.
     * @param canvas The canvas, used to compute relative and fluid sizes.
     */
    private fontSize(size: string, canvas: HTMLCanvasElement): number | undefined {
        if (!size) {
            return undefined;
        }

        // The browser computes the size in pixels, also for units such as rem and fluid sizes
        const probe = document.createElement('span');
        probe.style.fontSize = size;
        probe.style.position = 'absolute';
        probe.style.visibility = 'hidden';
        canvas.parentElement?.appendChild(probe);
        const pixels = parseFloat(getComputedStyle(probe).fontSize);
        probe.remove();

        return pixels > 0 ? pixels : undefined;
    }

    /**
     * Sets the minimum height of a chart based upon the amount of data sets.
     *
     * @param dataSets  The data sets passed to the chart.
     * @param thickness The thickness of each bar.
     * @param canvas    The canvas the height needs to be applied to.
     */
    private setChartHeight(
        dataSets: Array<{ data: number[] }>,
        thickness: number,
        canvas: HTMLCanvasElement,
    ): void {
        let height = canvas.height;

        if (typeof dataSets[0] !== 'undefined' && typeof dataSets[0].data !== 'undefined') {
            height = dataSets[0].data.length * (thickness + 10) + 64;
        }

        if (height < 500) {
            height = 500;
        }

        const wrapper = canvas.closest<HTMLElement>('.wfr-charts-wrapper');
        if (wrapper) {
            setHeight(wrapper, height);
        }
    }
}

export const charts = new Charts();
