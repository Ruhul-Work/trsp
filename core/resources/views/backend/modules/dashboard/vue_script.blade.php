<script>
    var domainPath = '{{ env('APP_URL') }}';
    new Vue({
        el: '#app',
        data() {
            return {
                monthlySales: [],
                monthlyOrders: [],
                chart: null,
                totalOrders: 0,
                todayOrders: 0,
                totalSales: 0,
                todaySales: 0,
                pendingOrders: 0,
                completeOrders: 0,
                recentProducts: [],
                lowStockProducts: [],
                // False until the first response arrives; the lists show "Loading..." until then.
                isLoaded: false,
            };
        },
        methods: {
            loadData() {
                axios.get(`${domainPath}api/dashboard/`)
                    .then(response => {
                        this.isLoaded = true;
                        this.monthlySales = this.formatChartData(response.data.monthlySales);
                        this.monthlyOrders = this.formatChartData(response.data.monthlyOrders);
                        if (this.chart) {
                            this.updateChart();
                        } else {
                            this.initChart();
                        }
                        this.animateValue('todayOrders', 0, response.data.todayOrders, 2000);
                        this.animateValue('totalOrders', 0, response.data.totalOrders, 2000);
                        this.animateValue('pendingOrders', 0, response.data.pendingOrders, 2000);
                        this.animateValue('completeOrders', 0, response.data.completeOrders, 2000);
                        this.animateValue('todaySales', 0, response.data.todaySales, 2000, true);
                        this.animateValue('totalSales', 0, response.data.totalSales, 2000, true);
                        // Handle recent and low-stock products
                        this.recentProducts = response.data.recentProducts;
                        this.lowStockProducts = response.data.lowStockProducts;
                    })
                    .catch(error => {
                        this.isLoaded = true;
                        console.error('An error occurred while fetching data:', error);
                    });
            },
            formatChartData(data) {

                return Array.from({
                    length: 12
                }, (_, i) => {
                    const month = i + 1;
                    return [
                        new Date(new Date().getFullYear(), i).getTime(),
                        data[month] || 0,
                    ];
                });
            },
            initChart() {
                // Sales (taka) and orders (count) differ by thousands, so each series gets its own
                // y-axis: sales on the left, orders on the right. Otherwise the orders line stays flat at 0.
                const options = {
                    chart: {
                        type: "area",
                        height: 320,
                        fontFamily: "inherit",
                        foreColor: "#64748b",
                        toolbar: {
                            show: false
                        },
                        zoom: {
                            enabled: false
                        },
                    },
                    colors: ['#4f46e5', '#10b981'],
                    stroke: {
                        curve: "smooth",
                        width: 3,
                    },
                    fill: {
                        type: "gradient",
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.35,
                            opacityTo: 0.02,
                            stops: [0, 90, 100],
                        },
                    },
                    dataLabels: {
                        enabled: false
                    },
                    series: [{
                        name: "Sales",
                        data: this.monthlySales
                    },
                        {
                            name: "Orders",
                            data: this.monthlyOrders
                        },
                    ],
                    markers: {
                        size: 0,
                        hover: {
                            size: 5
                        },
                    },
                    xaxis: {
                        type: "datetime",
                        axisBorder: {
                            show: false
                        },
                        axisTicks: {
                            show: false
                        },
                        labels: {
                            formatter: (val) => new Date(val).toLocaleDateString('en-GB', {
                                month: 'short',
                            }),
                        },
                        tooltip: {
                            enabled: false
                        },
                    },
                    yaxis: [{
                        seriesName: "Sales",
                        min: 0,
                        labels: {
                            formatter: (value) => '৳ ' + this.formatAxisNumber(value),
                        },
                    },
                        {
                            seriesName: "Orders",
                            opposite: true,
                            min: 0,
                            labels: {
                                formatter: (value) => Math.round(value),
                            },
                        },
                    ],
                    grid: {
                        borderColor: "#eef2f7",
                        strokeDashArray: 4,
                        padding: {
                            left: 8,
                            right: 8
                        },
                    },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        x: {
                            formatter: (val) => new Date(val).toLocaleDateString('en-GB', {
                                month: 'long',
                                year: 'numeric',
                            }),
                        },
                        y: {
                            formatter: (value, { seriesIndex }) => {
                                if (seriesIndex === 0) {
                                    return '৳ ' + Number(value).toLocaleString('en-IN', { maximumFractionDigits: 0 });
                                }
                                return Math.round(value) + ' orders';
                            },
                        },
                    },
                    // The page shows its own legend in the panel header.
                    legend: {
                        show: false
                    },
                };

                this.chart = new ApexCharts(
                    document.querySelector("#timeline-chart"),
                    options
                );
                this.chart.render();
            },
            updateChart() {
                this.chart.updateSeries([{
                    name: "Sales",
                    data: this.monthlySales
                },
                    {
                        name: "Orders",
                        data: this.monthlyOrders
                    },
                ]);
            },
            formatPrice(price) {

                return parseFloat(price).toFixed(0);
            },

            // Short axis label: 1500 -> 1.5k, 250000 -> 2.5L, 12000000 -> 1.2Cr.
            formatAxisNumber(value) {
                if (value >= 10000000) {
                    return (value / 10000000).toFixed(1) + 'Cr';
                }
                if (value >= 100000) {
                    return (value / 100000).toFixed(1) + 'L';
                }
                if (value >= 1000) {
                    return (value / 1000).toFixed(1) + 'k';
                }
                return Math.round(value);
            },
            
            
            

            formatWithK(value) {
                if (value >= 1000000000) {
                    // Convert to billions with 'B'
                    return (value / 1000000000).toFixed(3) + 'B';
                } else if (value >= 10000000) {
                    // Convert to crores with 'Cr'
                    return (value / 10000000).toFixed(3) + 'Cr';
                } else if (value >= 1000000) {
                    // Convert to millions with 'M'
                    return (value / 1000000).toFixed(3) + 'M';
                } else if (value >= 100000) {
                    // Convert to lakhs with 'L'
                    return (value / 100000).toFixed(3) + 'L';
                } else if (value >= 1000) {
                    // Convert to thousands with 'k'
                    return (value / 1000).toFixed(2) + 'k';
                } else {
                    // Keep two decimal places for smaller values
                    return value.toFixed(2);
                }
            },

            getImageUrl(relativePath) {
                if (relativePath) {
                    return domainPath + relativePath;
                } else {
                    return domainPath +
                        'theme/frontend/assets/img/default/book.png';
                }
            },
            animateValue(refName, start, end, duration, isCurrency = false) {
                let startTimestamp = null;
                const step = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    let value = progress * (end - start) + start;
                    if (isCurrency || value >= 1000) {
                        this[refName] = this.formatWithK(value);
                    } else {
                        this[refName] = Math.floor(value);
                    }

                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
            },
        },
        mounted() {
            this.loadData();
        },
    });
</script>


{{--<script>--}}
{{--    var domainPath = '{{ env('APP_URL') }}';--}}

{{--    new Vue({--}}
{{--        el: '#app',--}}
{{--        data() {--}}
{{--            return {--}}
{{--                totalOrders: 0,--}}
{{--                todayOrders: 0,--}}
{{--                totalSales: 0.00,--}}
{{--                todaySales: 0.00,--}}
{{--                pendingOrders: 0,--}}
{{--                completeOrders: 0,--}}
{{--                recentProducts: [],--}}
{{--                lowStockProducts: [],--}}
{{--            };--}}
{{--        },--}}
{{--        methods: {--}}
{{--            loadData() {--}}
{{--                axios.get(`${domainPath}api/dashboard/`)--}}
{{--                    .then(response => {--}}
{{--                        // Animate integer-based values like orders and statuses--}}
{{--                        this.animateValue('todayOrders', 0, response.data.todayOrders, 2000);--}}
{{--                        this.animateValue('totalOrders', 0, response.data.totalOrders, 2000);--}}
{{--                        this.animateValue('pendingOrders', 0, response.data.pendingOrders, 2000);--}}
{{--                        this.animateValue('completeOrders', 0, response.data.completeOrders, 2000);--}}

{{--                        // Animate currency-based values like sales--}}
{{--                        this.animateValue('todaySales', 0, response.data.todaySales, 2000, true);--}}
{{--                        this.animateValue('totalSales', 0, response.data.totalSales, 2000, true);--}}

{{--                        // Handle recent and low-stock products--}}
{{--                        this.recentProducts = response.data.recentProducts;--}}
{{--                        this.lowStockProducts = response.data.lowStockProducts;--}}
{{--                    })--}}
{{--                    .catch(error => {--}}
{{--                        console.error('An error occurred:', error);--}}
{{--                    });--}}
{{--            },--}}
{{--            formatPrice(price) {--}}
{{--                // Ensure price is a number and format it--}}
{{--                return parseFloat(price).toFixed(2);--}}
{{--            },--}}
{{--            formatWithK(value) {--}}
{{--                // Format large numbers with 'k' suffix for thousands--}}
{{--                if (value >= 1000) {--}}
{{--                    return Math.round(value / 1000) + 'k';  // Remove decimal places for values >= 1000--}}
{{--                } else {--}}
{{--                    return value.toFixed(2);  // Keep two decimal places for smaller values--}}
{{--                }--}}
{{--            },--}}
{{--          --}}
{{--            getImageUrl(relativePath) {--}}
{{--                if (relativePath) {--}}
{{--                    return domainPath + relativePath; // Return the full URL if relativePath exists--}}
{{--                } else {--}}
{{--                    return domainPath + 'theme/frontend/assets/img/default/book.png'; // Return default image URL if no relativePath--}}
{{--                }--}}
{{--            },--}}
{{--            animateValue(refName, start, end, duration, isCurrency = false) {--}}
{{--                let startTimestamp = null;--}}
{{--                const step = (timestamp) => {--}}
{{--                    if (!startTimestamp) startTimestamp = timestamp;--}}
{{--                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);--}}
{{--                    let value = progress * (end - start) + start;--}}

{{--                    // Apply formatting based on whether it's currency or an integer value--}}
{{--                    if (isCurrency || value >= 1000) {--}}
{{--                        this[refName] = this.formatWithK(value);  // Format with 'k' for large numbers--}}
{{--                    } else {--}}
{{--                        this[refName] = Math.floor(value);  // Round down for integer values below 1000--}}
{{--                    }--}}

{{--                    if (progress < 1) {--}}
{{--                        window.requestAnimationFrame(step);--}}
{{--                    }--}}
{{--                };--}}
{{--                window.requestAnimationFrame(step);--}}
{{--            },--}}
{{--        },--}}
{{--        mounted() {--}}
{{--            this.loadData();--}}
{{--        },--}}
{{--    });--}}
{{--</script>--}}


