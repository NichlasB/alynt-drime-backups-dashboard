export const dashboardFixturePath = id => '/wp-admin/tools.php?page=alynt-drime-backups-dashboard&tab=site&site_id=' + id;
const fixtureDashboardPaths = new Set([1, 2, 3].map(dashboardFixturePath));

export function fixtureResponseBodyLimit(url, checkpoint) {
    // The full WordPress admin page can exceed the old cap. Only the exact
    // seeded detail routes in full acceptance get the separate finite budget.
    return !checkpoint && fixtureDashboardPaths.has(url) ? 131072 : 65536;
}

/**
 * Emit only fixed evidence from one owned admin response. Never retain the
 * exception text, response content, header values, or status number.
 */
export async function classifyFirstResponse(read) {
    let headersArrived = false;
    let signal;
    let bodyLimit = false;
    const observer = {
        headers: () => { headersArrived = true; },
        deadline: value => { signal = value; },
        bodyLimit: () => { bodyLimit = true; },
    };
    let failure = 'none';
    try {
        const {status} = await read(observer);
        if (status !== 200 || !headersArrived) failure = 'unexpected_response';
    } catch (error) {
        const code = error?.code;
        if (bodyLimit) failure = 'body_limit';
        else if (signal?.aborted) failure = 'deadline';
        else if (code === 'HPE_HEADER_OVERFLOW') failure = 'header_limit';
        else if (['ECONNRESET', 'EPIPE', 'ERR_STREAM_PREMATURE_CLOSE'].includes(code)) {
            failure = headersArrived ? 'premature_close' : 'socket_error';
        } else if (['ECONNREFUSED', 'ENOENT', 'EACCES', 'ETIMEDOUT'].includes(code)) {
            failure = 'socket_error';
        } else failure = 'other';
    }
    return {headers_arrived: headersArrived, failure_category: failure};
}
