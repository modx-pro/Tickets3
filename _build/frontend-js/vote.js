Tickets3.Vote = {

    comment: {
        /**
         * Votes for a comment. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - comment id (legacy signature)
         * @param {number} [value] - 1|-1 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder) {
                return false;
            }
            const isUnvote = holder.classList.contains('vote--inactive')
                && link.classList.contains('vote__button--voted');
            if (holder.classList.contains('vote--inactive') && !isUnvote) {
                return false;
            }
            if (isUnvote) {
                value = 0;
            }
            const rating = holder.querySelector('[data-vote-value]');
            const isRefrain = (parseInt(value, 10) === 0);
            Tickets3.post({action: 'comment/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    if (isRefrain) {
                        link.classList.remove('vote__button--voted');
                        holder.classList.remove('vote--inactive');
                        holder.classList.add('vote--active');
                    } else {
                        link.classList.add('vote__button--voted');
                        holder.classList.remove('vote--active');
                        holder.classList.add('vote--inactive');
                    }
                    if (rating) {
                        rating.textContent = response.data.rating;
                        if (response.data.title) {
                            rating.setAttribute('title', response.data.title);
                        }
                        rating.classList.remove('vote__value--positive', 'vote__value--negative');
                        if (response.data.status == 1) {
                            rating.classList.add('vote__value--positive');
                        } else if (response.data.status == -1) {
                            rating.classList.add('vote__value--negative');
                        }
                    }
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    },
    ticket: {
        /**
         * Votes for a ticket. Holder is the [data-vote-target] element.
         * @param {HTMLElement} link - the clicked vote button
         * @param {HTMLElement|string|number} holder - vote container, or legacy id
         * @param {number|string} [id] - ticket id (legacy signature)
         * @param {number} [value] - 1|-1|0 (legacy signature)
         */
        vote: function (link, holder, id, value) {
            if (value === undefined) {
                value = id;
                id = holder;
                holder = link.closest ? link.closest('[data-vote-target]') : null;
            }
            if (!holder) {
                return false;
            }
            const isUnvote = holder.classList.contains('vote--inactive')
                && link.classList.contains('vote__button--voted');
            if (holder.classList.contains('vote--inactive') && !isUnvote) {
                return false;
            }
            if (isUnvote) {
                value = 0;
            }
            const isRefrain = (parseInt(value, 10) === 0);
            Tickets3.post({action: 'ticket/vote', id: id, value: value}, function (response) {
                if (response.success) {
                    let rating = holder.querySelector('[data-vote-value]');
                    if (isRefrain) {
                        link.classList.remove('vote__button--voted');
                        holder.classList.remove('vote--inactive');
                        holder.classList.add('vote--active');
                    } else {
                        link.classList.add('vote__button--voted');
                        holder.classList.remove('vote--active');
                        holder.classList.add('vote--inactive');
                        if (!rating) {
                            // Active state renders the refrain button in
                            // place of the value; create the value span
                            // now (CSS shows it in the inactive state).
                            rating = document.createElement('span');
                            rating.className = 'vote__value';
                            rating.setAttribute('data-vote-value', '');
                            const refrain = holder.querySelector('.vote__button--refrain');
                            if (refrain) {
                                holder.insertBefore(rating, refrain);
                            } else {
                                holder.insertBefore(rating, link);
                            }
                        }
                    }
                    if (rating) {
                        rating.textContent = response.data.rating;
                        if (response.data.title) {
                            rating.setAttribute('title', response.data.title);
                        }
                        rating.classList.remove('vote__value--positive', 'vote__value--negative');
                        if (response.data.status == 1) {
                            rating.classList.add('vote__value--positive');
                        } else if (response.data.status == -1) {
                            rating.classList.add('vote__value--negative');
                        }
                    }
                } else {
                    Tickets3.Message.error(response.message);
                }
            });

            return true;
        }
    }
};
