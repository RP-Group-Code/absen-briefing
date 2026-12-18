<script>
    async function confirmWinnerRemoval(ids, detail) {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Batalkan kemenangan?',
            text: detail + ' Hadiah kembali ke stok dan peserta bisa diundi lagi. Data peserta tetap tersimpan.',
            input: 'password',
            inputLabel: 'Kata sandi akun yang sedang login',
            inputAttributes: { autocomplete: 'current-password' },
            inputValidator: value => value ? undefined : 'Masukkan kata sandi Anda.',
            showCancelButton: true,
            cancelButtonText: 'Kembali',
            confirmButtonText: 'Ya, batalkan kemenangan',
            confirmButtonColor: '#ce2027',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            allowEscapeKey: () => !Swal.isLoading(),
            preConfirm: async password => {
                try {
                    const response = await fetch(@json(route('bcf.undian.reject')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token())
                        },
                        body: JSON.stringify({ ids, confirmed: true, password })
                    });
                    const data = await response.json();
                    if (response.ok && data.success) return true;
                    Swal.getInput().value = '';
                    Swal.showValidationMessage(data.errors?.password
                        ? 'Kata sandi salah. Silakan coba lagi.'
                        : 'Data berubah atau sesi berakhir. Muat ulang halaman.');
                } catch {
                    Swal.showValidationMessage('Status pembatalan belum diketahui. Muat ulang halaman untuk memeriksa hasilnya.');
                }
                return false;
            }
        });
        if (result.isConfirmed) {
            await Swal.fire({ icon: 'success', title: 'Kemenangan dibatalkan', text: 'Hadiah kembali ke stok.' });
            window.location.reload();
        }
    }
</script>
