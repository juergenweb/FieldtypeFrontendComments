<?php

declare(strict_types=1);

namespace Tests\Core;

use FrontendComments\FrontendComment;
use FrontendComments\FrontendCommentArray;
use ProcessWire\Database;
use ProcessWire\Field;
use ProcessWire\FrontendCommentsManager;
use ProcessWire\Page;
use ProcessWire\Sanitizer;
use ProcessWire\TestServices;
use ProcessWire\WireInputData;
use Tests\Support\TestCase;

/**
 * Regression test for a bug where the Comments Manager (the admin "list all comments" overview,
 * as opposed to editing comments one page at a time) silently failed to save status/feedback
 * changes for comments belonging to any page other than one single, arbitrary page - which is why
 * moderating comments from that overview looked like it simply did nothing, with the status
 * staying "pending" no matter what was picked.
 *
 * Root cause: FrontendCommentsManager::getComments() (which populates $this->comments for that
 * overview) loads comments spanning potentially MANY different pages with a single raw SQL query,
 * calling $comments->setPage($page) once per database row as it goes - so by the time the loop
 * ends, $this->comments->getPage() reflects only whichever page happened to be fetched LAST, not
 * every page actually represented in the list. The old ___processInput() nonetheless resolved
 * ALL submitted changes against that one page:
 *
 *   $page = $this->comments->getPage();
 *   $comments = $page->$fieldName;               // reloads ONLY that one page's comments
 *   ...
 *   $comment = $comments->findOne((int)$id);      // null for any id belonging to another page
 *   if ($comment) { ... }                         // silently skipped - no error, no save
 *
 * so submitting changes for comments from more than one page at once (the normal case for an
 * overview list spanning the whole site) saved at most one of them.
 *
 * The fix resolves each submitted comment's own correct page individually (every comment already
 * carries it - see getComments()/the FrontendComment constructor) and loads/caches each page's own
 * comments array separately, instead of reusing one shared page/array for the whole batch.
 */
final class FrontendCommentsManagerProcessInputTest extends TestCase
{
    private function newManager(): FrontendCommentsManager
    {
        $manager = $this->newWithoutConstructor(FrontendCommentsManager::class);
        $this->setProp($manager, 'database', new Database());
        $this->setProp($manager, 'sanitizer', new Sanitizer());
        return $manager;
    }

    private function newCommentArray(): FrontendCommentArray
    {
        return $this->newWithoutConstructor(FrontendCommentArray::class);
    }

    private function newComment(int $id, int $status, Page $page, Field $field): FrontendComment
    {
        $comment = $this->newWithoutConstructor(FrontendComment::class);
        $comment->set('id', $id);
        $comment->set('status', $status);
        $comment->set('old_status', $status);
        $comment->set('moderation_feedback', '');
        $comment->set('page', $page);
        $comment->set('field', $field);
        return $comment;
    }

    public function testSavesStatusChangesForCommentsBelongingToDifferentPages(): void
    {
        $field = $this->newField(1, 'comments');

        $pageA = new Page();
        $pageA->id = 10;
        $pageB = new Page();
        $pageB->id = 20;

        // Mirrors getComments(): one raw-SQL-loaded array spanning BOTH pages, whose own
        // setPage()/getPage() only ever remembers the LAST page touched while building it (pageB) -
        // exactly like the real fetch loop in getComments() does.
        $listComments = $this->newCommentArray();
        $listComments->setField($field);
        $listComments->setPage($pageA);
        $listComments->add($this->newComment(1, 0, $pageA, $field)); // 0 = pendingApproval
        $listComments->setPage($pageB);
        $listComments->add($this->newComment(2, 0, $pageB, $field));
        $listComments->setTrackChanges();

        // Mirrors ___wakeupValue(): each page, loaded individually via $page->$fieldName, holds its
        // OWN, separate FrontendCommentArray containing only its OWN comment - deliberately
        // different object instances than the ones above, just like in production.
        $pageAComments = $this->newCommentArray();
        $pageAComments->setField($field);
        $pageAComments->setPage($pageA);
        $pageAComments->add($this->newComment(1, 0, $pageA, $field));
        $pageA->set('comments', $pageAComments);

        $pageBComments = $this->newCommentArray();
        $pageBComments->setField($field);
        $pageBComments->setPage($pageB);
        $pageBComments->add($this->newComment(2, 0, $pageB, $field));
        $pageB->set('comments', $pageBComments);

        // Records which page every actually-persisted status change belonged to.
        $spyFieldtype = new class {
            public array $savedPageIds = [];
            public function savePageField($page, $field): bool
            {
                $this->savedPageIds[] = $page->id;
                return true;
            }
        };
        TestServices::get('fieldtypes')->set('FrontendComments', $spyFieldtype);

        $manager = $this->newManager();
        $this->setProp($manager, 'comments', $listComments);

        // The admin approves BOTH comments - one on page A, one on page B - in a single
        // submission, exactly like ticking two rows of the Comments Manager's overview list and
        // saving once.
        $input = new WireInputData([
            'changes-1' => 'true',
            'status-1' => '1', // 1 = approved
            'changes-2' => 'true',
            'status-2' => '1',
        ]);

        $this->callMethod($manager, '___processInput', [$input]);

        sort($spyFieldtype->savedPageIds);
        self::assertSame(
            [10, 20],
            $spyFieldtype->savedPageIds,
            'a status change for a comment on EVERY distinct page in the batch must be persisted, not just the one page that FrontendCommentArray::getPage() happens to remember'
        );
    }
}
