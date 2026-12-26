Tickets3.author = {
/**
         * Toggles subscription to an author.
         * @param {number|string} author - author id
         */
        subscribe: function (author) {
            if (author) {
                Tickets3.post({action: 'author/subscribe', author: author}, function (response) {
                    if (response.success) {
                        Tickets3.Message.success(response.message);
                    } else {
                        Tickets3.Message.error(response.message);
                    }
                });
            }
        }
    };
