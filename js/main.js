async function sendJson(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(data)
    });
    return response.json();
}

document.addEventListener('click', async function (e) {
    const likeBtn = e.target.closest('[data-like]');
    if (likeBtn) {
        const type = likeBtn.dataset.type;
        const id = likeBtn.dataset.id;

        try {
            const result = await sendJson('like.php', {type, id});
            if (result.success) {
                const counter = likeBtn.querySelector('[data-like-count]');
                if (counter) {
                    counter.textContent = result.likes;
                }
            } else if (result.error) {
                alert(result.error);
            }
        } catch (err) {
            console.error(err);
            alert('Ошибка при отправке лайка');
        }
    }
});

