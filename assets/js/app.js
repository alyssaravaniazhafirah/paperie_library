/* PAPERIE LIBRARY — jam dan tanggal realtime WIB */
(() => {
  const dateElement = document.getElementById('live-date');
  const clockElement = document.getElementById('live-clock');

  if (!dateElement || !clockElement) return;

  const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    weekday: 'long',
    day: '2-digit',
    month: 'long',
    year: 'numeric'
  });

  const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23'
  });

  const updateDateTime = () => {
    const now = new Date();
    dateElement.textContent = dateFormatter.format(now);
    clockElement.textContent = timeFormatter.format(now) + ' WIB';
  };

  // Jalankan langsung saat script dimuat, lalu sinkronkan setiap detik.
  updateDateTime();
  window.setInterval(updateDateTime, 1000);

  // Perbarui segera ketika pengguna kembali ke tab.
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) updateDateTime();
  });
})();

(() => {
  const detailDialog = document.getElementById('catalog-detail-dialog');
  const detailBorrow = detailDialog
    ? document.getElementById('catalog-detail-borrow')
    : null;
  if (detailDialog) {
    const detailFields = {
      title: document.getElementById('catalog-detail-title'),
      author: document.getElementById('catalog-detail-author'),
      category: document.getElementById('catalog-detail-category'),
      year: document.getElementById('catalog-detail-year'),
      publisher: document.getElementById('catalog-detail-publisher'),
      isbn: document.getElementById('catalog-detail-isbn'),
      stock: document.getElementById('catalog-detail-stock'),
      rack: document.getElementById('catalog-detail-rack'),
      description: document.getElementById('catalog-detail-description')
    };

    document.querySelectorAll('[data-open-catalog-detail]').forEach((button) => {
      button.addEventListener('click', () => {
        detailFields.title.textContent = button.dataset.bookTitle;
        detailFields.author.textContent = button.dataset.bookAuthor;
        detailFields.category.textContent = button.dataset.bookCategory || '-';
        detailFields.year.textContent = button.dataset.bookYear || '-';
        detailFields.publisher.textContent = button.dataset.bookPublisher || '-';
        detailFields.isbn.textContent = button.dataset.bookIsbn || '-';
        detailFields.stock.textContent = button.dataset.bookStock || '-';
        detailFields.rack.textContent = button.dataset.bookRack || '-';
        detailFields.description.textContent = button.dataset.bookDescription || 'Deskripsi belum tersedia.';
        detailBorrow.dataset.openLoginBorrow = button.dataset.openCatalogDetail;
        detailBorrow.hidden = button.dataset.bookStatus === 'borrowed';
        detailDialog.showModal();
      });
    });

    document.querySelectorAll('[data-close-catalog-detail]').forEach((button) => {
      button.addEventListener('click', () => detailDialog.close());
    });

  }

  const dialog = document.getElementById('login-borrow-dialog');
  if (!dialog) return;

  const borrowDate = document.getElementById('login-borrow-date');
  const bookSelect = dialog.querySelector('select[name="id_buku"]');
  const existingAccount = dialog.querySelector('[data-existing-account]');
  const newAccount = dialog.querySelector('[data-new-account]');
  const createAccount = dialog.querySelector('[data-create-account]');
  const today = new Date();
  const localToday = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, '0'),
    String(today.getDate()).padStart(2, '0')
  ].join('-');

  document.querySelectorAll('[data-open-login-borrow]').forEach((button) => {
    button.addEventListener('click', () => {
      if (button.dataset.openLoginBorrow) {
        bookSelect.value = button.dataset.openLoginBorrow;
      }
      borrowDate.value = localToday;
      dialog.showModal();
    });

  });

  if (detailBorrow) {
    detailBorrow.addEventListener('click', () => {
      detailDialog.close();
      bookSelect.value = detailBorrow.dataset.openLoginBorrow;
      borrowDate.value = localToday;
      dialog.showModal();
    });
  }

  document.querySelectorAll('[data-close-login-borrow]').forEach((button) => {
    button.addEventListener('click', () => dialog.close());
  });

  createAccount.addEventListener('change', () => {
    const isNew = createAccount.checked;
    existingAccount.hidden = isNew;
    newAccount.hidden = !isNew;

    existingAccount.querySelectorAll('input').forEach((input) => {
      input.required = !isNew;
    });
    newAccount.querySelectorAll('input, textarea').forEach((input) => {
      input.required = isNew;
    });
  });

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
})();

(() => {
  const detailDialog = document.getElementById('book-detail-dialog');
  const borrowDialog = document.getElementById('borrow-dialog');
  const logoutDialog = document.getElementById('logout-dialog');

  const openDialog = (dialog) => {
    if (dialog && !dialog.open) dialog.showModal();
  };
  const closeDialog = (dialog) => {
    if (dialog && dialog.open) dialog.close();
  };

  if (detailDialog) {
    const fields = {
      title: document.getElementById('book-detail-title'),
      author: document.getElementById('book-detail-author'),
      category: document.getElementById('book-detail-category'),
      year: document.getElementById('book-detail-year'),
      publisher: document.getElementById('book-detail-publisher'),
      isbn: document.getElementById('book-detail-isbn'),
      stock: document.getElementById('book-detail-stock'),
      rack: document.getElementById('book-detail-rack'),
      description: document.getElementById('book-detail-description')
    };
    document.querySelectorAll('[data-open-book-detail]').forEach((button) => {
      button.addEventListener('click', () => {
        Object.entries(fields).forEach(([key, element]) => {
          if (element) element.textContent = button.dataset['book' + key[0].toUpperCase() + key.slice(1)] || '-';
        });
        const cover = document.getElementById('book-detail-cover');
        const noCover = document.getElementById('book-detail-no-cover');
        const coverName = button.dataset.bookCover || '';
        if (cover && noCover) {
          if (coverName) {
            cover.src = 'uploads/' + encodeURIComponent(coverName);
            cover.classList.remove('hidden');
            noCover.classList.add('hidden');
          } else {
            cover.removeAttribute('src');
            cover.classList.add('hidden');
            noCover.classList.remove('hidden');
          }
        }
        const borrowButton = document.getElementById('book-detail-borrow');
        if (borrowButton) {
          borrowButton.dataset.bookId = button.dataset.openBookDetail;
          borrowButton.hidden = Number(button.dataset.bookStock || 0) < 1;
        }
        openDialog(detailDialog);
      });
    });
    document.querySelectorAll('[data-close-book-detail]').forEach((button) => {
      button.addEventListener('click', () => closeDialog(detailDialog));
    });
    detailDialog.addEventListener('click', (event) => {
      if (event.target === detailDialog) closeDialog(detailDialog);
    });
  }

  if (borrowDialog) {
    const bookId = document.getElementById('borrow-book-id');
    const title = document.getElementById('borrow-book-title');
    const author = document.getElementById('borrow-book-author');
    const openBorrow = (id, bookTitle, bookAuthor) => {
      if (!id) return;
      bookId.value = id;
      title.textContent = bookTitle || 'Buku pilihan';
      author.textContent = bookAuthor || '';
      closeDialog(detailDialog);
      openDialog(borrowDialog);
    };
    document.querySelectorAll('[data-open-borrow]').forEach((button) => {
      button.addEventListener('click', () => openBorrow(
        button.dataset.openBorrow, button.dataset.bookTitle, button.dataset.bookAuthor
      ));
    });
    const detailBorrow = document.getElementById('book-detail-borrow');
    if (detailBorrow) detailBorrow.addEventListener('click', () => {
      const detailTitle = document.getElementById('book-detail-title')?.textContent || '';
      const detailAuthor = document.getElementById('book-detail-author')?.textContent || '';
      openBorrow(detailBorrow.dataset.bookId, detailTitle, detailAuthor);
    });
    document.querySelectorAll('[data-close-borrow]').forEach((button) => {
      button.addEventListener('click', () => closeDialog(borrowDialog));
    });
    borrowDialog.addEventListener('submit', (event) => {
      if (!bookId.value) {
        event.preventDefault();
        window.alert('Pilih buku yang akan dipinjam terlebih dahulu.');
        return;
      }
      const submitButton = borrowDialog.querySelector('button[name="borrow_book"]');
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Memproses...';
      }
    });
    borrowDialog.addEventListener('click', (event) => {
      if (event.target === borrowDialog) closeDialog(borrowDialog);
    });
  }

  if (logoutDialog) {
    document.querySelectorAll('[data-open-logout]').forEach((button) => {
      button.addEventListener('click', () => openDialog(logoutDialog));
    });
    document.querySelectorAll('[data-close-logout]').forEach((button) => {
      button.addEventListener('click', () => closeDialog(logoutDialog));
    });
    logoutDialog.addEventListener('click', (event) => {
      if (event.target === logoutDialog) closeDialog(logoutDialog);
    });
  }

  document.querySelectorAll('form[data-confirm-submit]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirmSubmit || 'Lanjutkan?')) event.preventDefault();
    });
  });
})();

(() => {
  const dialog = document.getElementById('borrower-detail-dialog');
  if (!dialog) return;
  const fields = {
    name: document.getElementById('borrower-detail-name'),
    id: document.getElementById('borrower-detail-id'),
    username: document.getElementById('borrower-detail-username'),
    phone: document.getElementById('borrower-detail-phone'),
    address: document.getElementById('borrower-detail-address')
  };

  // Delegasi event membuat tombol detail tetap berfungsi setelah tabel diperbarui otomatis.
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-open-borrower-detail]');
    if (!button) return;
    fields.name.textContent = button.dataset.borrowerName || 'Detail peminjam';
    fields.id.textContent = button.dataset.borrowerId || '-';
    fields.username.textContent = button.dataset.borrowerUsername || '-';
    fields.phone.textContent = button.dataset.borrowerPhone || '-';
    fields.address.textContent = button.dataset.borrowerAddress || 'Alamat belum tersedia.';
    if (!dialog.open) dialog.showModal();
  });

  document.querySelectorAll('[data-close-borrower-detail]').forEach((button) => {
    button.addEventListener('click', () => dialog.close());
  });
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
})();
