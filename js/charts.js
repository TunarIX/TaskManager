const chartData = JSON.parse(
    document.getElementById("chartData").textContent
);

if (typeof Chart === "undefined") {

    document.getElementById("chartError").hidden = false;

} else {

    // Status distribution

    new Chart(document.getElementById("statusChart"), {

        type: "doughnut",

        data: {

            labels: chartData.status.labels,

            datasets: [{

                data: chartData.status.values,

                backgroundColor: [
                    "#f59e0b",
                    "#3b82f6",
                    "#22c55e",
                    "#ef4444"
                ],

                borderWidth: 2
            }]
        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: "bottom"
                }
            }
        }
    });


    // Priority distribution

    createBarChart(
        "priorityChart",
        chartData.priority,
        [
            "#94a3b8",
            "#3b82f6",
            "#f59e0b",
            "#f97316",
            "#dc2626"
        ]
    );


    // Category distribution

    createBarChart(
        "categoryChart",
        chartData.category,
        "#6366f1",
        true
    );


    // Requirement statistics

    createBarChart(
        "requirementChart",
        chartData.requirements,
        "#0891b2",
        true
    );


    // Monthly completed tasks

    createBarChart(
        "monthlyChart",
        chartData.monthly,
        "#16a34a"
    );
}


// Reusable function for bar charts

function createBarChart(id, dataset, colors, horizontal = false) {

    new Chart(document.getElementById(id), {

        type: "bar",

        data: {

            labels: dataset.labels,

            datasets: [{

                label: "Number of Tasks",

                data: dataset.values,

                backgroundColor: colors,

                borderRadius: 5
            }]
        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            indexAxis: horizontal ? "y" : "x",

            plugins: {

                legend: {
                    display: false
                }
            },

            scales: {

                [horizontal ? "x" : "y"]: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
}