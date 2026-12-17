/**
 * Run with Playwright MCP's browser_run_code on a fresh English Playground.
 * Start on its Categories screen. This changes categories, post 1 and permalinks.
 */
async page => {

	const origin = new URL( page.url() ).origin;

	if ( ! /^http:\/\/127\.0\.0\.1:90\d\d$/.test( origin ) )
		throw new Error( 'Use a disposable local Playground.' );

	const categories = `${origin}/wp-admin/edit-tags.php?taxonomy=category`;
	const permalinks = `${origin}/wp-admin/options-permalink.php`;
	const settings   = `${origin}/wp-admin/admin.php?page=theseoframework-settings`;
	const toggle     = page.locator( 'input[name$="[allow_random_redirects]"]' );
	const example    = page.locator(
		'span:has(input[name$="[allow_random_redirects]"]) + p code',
	);
	const canonical  = page.getByText( 'Canonical', { exact: true } )
		.first();
	const save       = page.locator( '#tsf-settings input[name=submit]' )
		.first();
	const get        = url => page.request.get( url, { maxRedirects: 0 } );

	// Give both shortened paths a real archive.
	const ids = await page.evaluate( async () => {

		const ids = [];

		for ( const name of [ 'random', 'surprise' ] ) {
			const term = await wp.apiFetch( {
				path:   '/wp/v2/categories',
				method: 'POST',
				data:   { name },
			} );
			ids.push( term.id );
		}

		await wp.apiFetch( {
			path:   '/wp/v2/posts/1',
			method: 'POST',
			data:   { categories: ids },
		} );

		return ids;
	} );

	/**
	 * Check conflict batching, the SEO Bar and both forms of the redirect.
	 *
	 * @param {string} base Active random base, or an empty string when disabled.
	 */
	async function check( base ) {

		await page.goto( `${categories}&tsf-term-queries` );

		const queries = await page.locator( '#tsf-term-queries' )
			.textContent();

		if ( '1' !== queries )
			throw new Error( `Expected one term conflict lookup, got ${queries}.` );

		const rows = await page.locator( '#the-list' )
			.innerHTML();

		if ( ! base && rows.includes( 'Term URL conflict' ) )
			throw new Error( 'Expected a conflict-free term list.' );

		// Check the category whose shortened URL is free and the seeded empty category.
		const archive = 'random' === base ? 'surprise' : 'random';

		for ( const [ path, status ] of [
			[ '/?random', 302 ],
			[ `/category/${archive}/?random`, 302 ],
			[ `/${archive}/?random`, 302 ],
			[ '/category/wpr-empty/?random', 404 ],
			[ '/wpr-empty/?random', 404 ],
		] ) {
			const response = await get( `${origin}${path}` );

			if ( response.status() !== ( base ? status : 200 ) )
				throw new Error( `Unexpected response for ${path}.` );
		}

		// An empty selection at the random base must not fall through to its category.
		if ( base ) {
			const empty = await get(
				`${origin}/${base}/?category_name=wpr-empty`,
			);

			if ( 404 !== empty.status() )
				throw new Error( `Expected a 404 for the empty selection at /${base}/.` );
		}

		for ( const [ index, slug ] of [ 'random', 'surprise' ].entries() ) {
			const row      = await page.locator( `#tag-${ids[ index ]}` )
				.innerHTML();
			const conflict = row.includes( 'random content redirects' );
			const url      = `${origin}/${slug}/`;
			const response = await get( url );

			if ( conflict !== ( slug === base ) )
				throw new Error( `Unexpected SEO Bar assessment for ${url}.` );

			if ( response.status() !== ( conflict ? 302 : 200 ) )
				throw new Error( `Unexpected response for ${url}.` );

			if (
				   ! conflict
				&& ! ( await response.text() ).includes( `rel="canonical" href="${url}"` )
			) {
				throw new Error( `Expected a self-referencing canonical at ${url}.` );
			}
		}
	}

	await page.goto( permalinks );
	const random    = page.locator( '#wp_random_base' );
	const supported = await random.count();

	await page.goto( settings );
	await canonical.click();

	if (
		   await toggle.getAttribute( 'type' ) !== ( supported ? 'checkbox' : 'hidden' )
		|| ( supported && ! await toggle.isChecked() )
	) {
		throw new Error( 'Unexpected random redirect setting.' );
	}

	if ( supported && await example.textContent() !== '/random/' )
		throw new Error( 'Expected the default random path.' );

	await page.locator( 'input[name$="[remove_taxonomy_bases][category]"]' )
		.check();
	await save.click();

	if ( ! supported && await toggle.inputValue() !== '1' )
		throw new Error( 'Saving settings changed the hidden random redirect setting.' );

	await check( supported ? 'random' : '' );

	if ( supported ) {
		await page.goto( permalinks );
		await random.fill( 'surprise' );
		await page.locator( '#submit' )
			.click();
		await check( 'surprise' );

		// Saving the toggle must update the routes without visiting Permalink Settings.
		for ( const allowed of [ false, true ] ) {
			await page.goto( settings );
			await canonical.click();

			if ( await example.textContent() !== '/surprise/' )
				throw new Error( 'Expected the configured random path.' );

			await toggle.setChecked( allowed );
			await save.click();
			await check( allowed ? 'surprise' : '' );
		}
	}

	// Introduce a permanent conflict only after checking the conflict-free list.
	const books = await page.evaluate( () => wp.apiFetch( {
		path:   '/wp/v2/categories',
		method: 'POST',
		data:   { name: 'wpr-books' },
	} ) );

	await page.goto( categories );

	const row = await page.locator( `#tag-${books.id}` )
		.innerHTML();

	if ( ! row.includes( 'A post type archive already uses this term URL.' ) )
		throw new Error( 'Expected the Books archive to own /wpr-books/.' );
}
