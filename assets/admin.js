( function () {
	'use strict';

	var tbody = document.querySelector( '.tph-table tbody' );
	var progress = document.getElementById( 'tph-progress' );
	var busy = false;

	function rowOf( repo ) {
		return tbody.querySelector( 'tr[data-repo="' + repo + '"]' );
	}

	function setBusy( on ) {
		busy = on;
		document.querySelectorAll( '.tph-wrap button' ).forEach( function ( b ) {
			b.disabled = on;
		} );
	}

	function run( repo, op, activate ) {
		var row = rowOf( repo );
		if ( row ) {
			row.classList.add( 'tph-working' );
			var cell = row.querySelector( '.tph-actions' );
			if ( cell ) {
				cell.insertAdjacentHTML( 'beforeend', '<span class="spinner is-active"></span>' );
			}
		}
		var fd = new FormData();
		fd.append( 'action', 'tph_run' );
		fd.append( 'nonce', TPH.nonce );
		fd.append( 'repo', repo );
		fd.append( 'op', op );
		fd.append( 'activate', activate ? '1' : '0' );
		return fetch( TPH.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.text();
			} )
			.then( function ( text ) {
				var j;
				try {
					// Upgrader kadang mencetak teks sebelum JSON; ambil bagian JSON-nya.
					j = JSON.parse( text.slice( text.indexOf( '{' ) ) );
				} catch ( e ) {
					j = { success: false, data: { message: 'Respons server tidak terbaca. Muat ulang halaman untuk melihat hasilnya.' } };
				}
				var cur = rowOf( repo );
				if ( j.data && j.data.row && cur ) {
					cur.outerHTML = j.data.row;
					var fresh = rowOf( repo );
					if ( fresh && j.success ) {
						fresh.classList.add( 'tph-done' );
					}
				} else if ( cur ) {
					cur.classList.remove( 'tph-working' );
					var sp = cur.querySelector( '.spinner' );
					if ( sp ) {
						sp.remove();
					}
					cur.querySelector( '.tph-actions' ).insertAdjacentHTML( 'beforeend', '<p class="tph-err">' + ( ( j.data && j.data.message ) || 'Gagal.' ) + '</p>' );
				}
				applyFilter();
				return j.success;
			} )
			.catch( function () {
				return false;
			} );
	}

	function runMany( jobs ) {
		if ( busy || ! jobs.length ) {
			if ( ! jobs.length ) {
				progress.textContent = 'Tidak ada plugin yang perlu diproses.';
			}
			return;
		}
		setBusy( true );
		var ok = 0;
		var i = 0;
		function next() {
			if ( i >= jobs.length ) {
				progress.textContent = 'Selesai: ' + ok + ' dari ' + jobs.length + ' berhasil.';
				setBusy( false );
				return;
			}
			var job = jobs[ i++ ];
			progress.textContent = 'Memproses ' + i + ' dari ' + jobs.length + '…';
			run( job.repo, job.op, job.activate ).then( function ( success ) {
				if ( success ) {
					ok++;
				}
				next();
			} );
		}
		next();
	}

	function picked() {
		return Array.prototype.map.call( tbody.querySelectorAll( '.tph-pick:checked' ), function ( c ) {
			return c.closest( 'tr' );
		} );
	}

	// Tombol per baris.
	tbody.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button[data-op]' );
		if ( ! b || busy ) {
			return;
		}
		var repo = b.closest( 'tr' ).getAttribute( 'data-repo' );
		if ( b.getAttribute( 'data-op' ) === 'check' ) {
			setBusy( true );
			progress.textContent = '';
			run( repo, 'check', false ).then( function () {
				var r = rowOf( repo );
				if ( r ) {
					r.classList.remove( 'tph-done' );
				}
				setBusy( false );
			} );
			return;
		}
		runMany( [ { repo: repo, op: b.getAttribute( 'data-op' ), activate: b.getAttribute( 'data-activate' ) === '1' } ] );
	} );

	// Pasang yang dicentang (yang sudah terpasang: diperbarui kalau ada update, diaktifkan kalau diminta).
	function bulkInstall( activate ) {
		var jobs = [];
		picked().forEach( function ( tr ) {
			var repo = tr.getAttribute( 'data-repo' );
			var state = tr.getAttribute( 'data-state' );
			var active = tr.getAttribute( 'data-active' ) === '1';
			if ( state === 'none' ) {
				jobs.push( { repo: repo, op: 'install', activate: activate } );
			} else if ( state === 'update' ) {
				jobs.push( { repo: repo, op: 'update', activate: activate } );
			} else if ( state === 'ok' && activate && ! active ) {
				jobs.push( { repo: repo, op: 'activate', activate: true } );
			}
		} );
		runMany( jobs );
	}

	document.getElementById( 'tph-bulk-install' ).addEventListener( 'click', function () {
		bulkInstall( true );
	} );
	document.getElementById( 'tph-bulk-install-only' ).addEventListener( 'click', function () {
		bulkInstall( false );
	} );
	document.getElementById( 'tph-bulk-update' ).addEventListener( 'click', function () {
		var jobs = Array.prototype.map.call( tbody.querySelectorAll( 'tr[data-state="update"]' ), function ( tr ) {
			return { repo: tr.getAttribute( 'data-repo' ), op: 'update', activate: false };
		} );
		runMany( jobs );
	} );

	document.getElementById( 'tph-all' ).addEventListener( 'change', function ( e ) {
		tbody.querySelectorAll( 'tr:not(.tph-hidden) .tph-pick' ).forEach( function ( c ) {
			c.checked = e.target.checked;
		} );
	} );

	var filter = document.getElementById( 'tph-filter' );
	function applyFilter() {
		var g = filter.value;
		tbody.querySelectorAll( 'tr' ).forEach( function ( tr ) {
			tr.classList.toggle( 'tph-hidden', !! g && tr.getAttribute( 'data-group' ) !== g );
		} );
	}
	filter.addEventListener( 'change', applyFilter );
} )();
