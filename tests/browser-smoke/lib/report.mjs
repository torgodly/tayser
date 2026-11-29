/**
 * Prints one line per visited route and a failure table; returns whether every page passed. Refused (403/404),
 * file and unreached routes are listed for information and never fail the run.
 */
export function printReport(rows) {
    const failures = rows.filter((row) => row.problems.length > 0);
    const counts = rows.reduce((total, row) => {
        total[row.kind] = (total[row.kind] ?? 0) + 1;

        return total;
    }, {});

    for (const row of rows) {
        const verdict = row.problems.length > 0 ? 'FAIL' : 'ok  ';
        console.log(
            `${verdict} ${row.portal}/${row.role} ${row.kind} ${row.status} ${row.path}`,
        );
    }

    console.log(`\nVisited: ${JSON.stringify(counts)}`);

    if (failures.length === 0) {
        console.log('No failures.');

        return true;
    }

    console.log(`\n${failures.length} failing page(s):`);
    console.log('| Portal | Role | Route | Path | Problem |');
    console.log('| --- | --- | --- | --- | --- |');

    for (const row of failures) {
        for (const problem of row.problems) {
            console.log(
                `| ${row.portal} | ${row.role} | ${row.route} | ${row.path} | ${problem.replaceAll('|', '\\|')} |`,
            );
        }
    }

    return false;
}
