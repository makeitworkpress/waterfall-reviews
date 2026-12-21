/**
 * Handles our comment form actions.
 */
import { claimElements, prevAll, rangeValue, slideDown, slideUp } from '../utils';

class Comments {
    /**
     * Sets up the rating fields of the comment form within the scope.
     *
     * @param scope The element or document to search in.
     */
    public initialize(scope: ParentNode = document): void {
        // Reflect the rating slider value into its label.
        claimElements<HTMLInputElement>('.comment-form-rating input', scope).forEach((input) => {
            input.addEventListener('change', () => rangeValue(input));
        });

        // Toggle the rating fields when the "reply" checkbox changes.
        claimElements<HTMLInputElement>('#wfr-reply', scope).forEach((reply) => this.reply(reply));
    }

    /**
     * Toggles the rating fields when the "reply" checkbox changes.
     *
     * @param reply The checkbox to reply without a rating.
     */
    private reply(reply: HTMLInputElement): void {
        reply.addEventListener('change', () => {
            const replyContainer = reply.closest<HTMLElement>('.comment-form-reply');
            if (!replyContainer) {
                return;
            }

            prevAll(replyContainer, '.comment-form-rating').forEach((rating) => {
                if (reply.checked) {
                    slideUp(rating);
                } else {
                    slideDown(rating);
                }
            });
        });
    }
}

export const comments = new Comments();
