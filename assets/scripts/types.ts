/**
 * Shapes of the data that the PHP components print for the front-end scripts.
 *
 * See Views\Components\Charts::get_chart_data(), which prints the chart data as JSON in the
 * `data-wfr-config` attribute of the chart. Keep these definitions in sync with that method.
 */

/** A data set of a chart, with a value for each label. */
export interface ChartDataSet {
    label: string;
    data: Array<number | string>;
}

/** The labels (review titles) and data set of a chart. */
export interface ChartData {
    labels: string[];
    dataSet: ChartDataSet;
}

/** The normal and price weighted data of a chart. */
export interface ChartPayload {
    normal: ChartData;
    weighted: ChartData;
}
