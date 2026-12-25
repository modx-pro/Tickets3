<?php

declare(strict_types=1);

namespace ModxPro\Tickets\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets\Service\Files;
use Tickets\Tickets;

require_once dirname(__DIR__, 2) . '/model/tickets/tickets.class.php';

final class FilesServiceTest extends TestCase
{
    public function testFacadeKeepsPublicFileSignatures(): void
    {
        $tickets = $this->makeTickets();

        $this->assertTrue(method_exists($tickets, 'canManageFileByOwner'));
        $this->assertTrue(method_exists($tickets, 'canManageFile'));
        $this->assertTrue(method_exists($tickets, 'getFileComment'));
        $this->assertTrue(method_exists($tickets, 'decorateFileItem'));
        $this->assertTrue(method_exists($tickets, 'fileUpload'));
        $this->assertTrue(method_exists($tickets, 'fileUploadComment'));
        $this->assertTrue(method_exists($tickets, 'fileDelete'));
        $this->assertTrue(method_exists($tickets, 'fileDesc'));
        $this->assertTrue(method_exists($tickets, 'fileSort'));
    }

    public function testOwnerCanManageOwnFile(): void
    {
        $files = $this->makeFiles(7, false, false, array());

        $this->assertTrue($files->canManageFileByOwner(7));
        $this->assertFalse($files->canManageFileByOwner(8));
        $file = new \CommentTestObject();
        $file->fromArray(array('createdby' => 7));
        $this->assertTrue($files->canManageFile($file));
    }

    public function testSudoAdministratorAndEditDocumentCanManageForeignFile(): void
    {
        $this->assertTrue($this->makeFiles(1, true, false, array())->canManageFileByOwner(99));
        $this->assertTrue($this->makeFiles(1, false, true, array())->canManageFileByOwner(99));
        $this->assertTrue($this->makeFiles(1, false, false, array('edit_document'))->canManageFileByOwner(99));
    }

    public function testMissingUserCannotManageFile(): void
    {
        $tickets = $this->makeTickets();
        $tickets->modx->user = null;
        $files = new Files($tickets);

        $this->assertFalse($files->canManageFileByOwner(1));
    }

    public function testDecorateFileItemEscapesPreviewAndNormalizesNulls(): void
    {
        $files = $this->makeFiles(1, false, false, array());
        $image = $files->decorateFileItem(array(
            'thumb' => '/thumb/"onclick=alert(1).jpg',
            'description' => '<b>x</b>',
            'deleted' => 1,
            'new' => 1,
            'file' => null,
        ));

        $this->assertSame('', $image['file']);
        $this->assertSame(' file--deleted file--new', $image['file_class']);
        $this->assertStringContainsString('src="/thumb/&quot;onclick=alert(1).jpg"', $image['file_preview']);
        $this->assertStringContainsString('alt="&lt;b&gt;x&lt;/b&gt;"', $image['file_preview']);

        $plain = $files->decorateFileItem(array(
            'thumb' => '',
            'file' => '<script>x</script>.pdf',
            'name' => 'doc.pdf',
        ));
        $this->assertSame('&lt;script&gt;x&lt;/script&gt;.pdf', $plain['file_preview']);
    }

    public function testFacadeDecorateAndAclDelegateToFilesService(): void
    {
        $tickets = $this->makeTickets(3, false, false, array());
        $item = $tickets->decorateFileItem(array('file' => 'a.jpg', 'thumb' => ''));

        $this->assertSame('a.jpg', $item['file_preview']);
        $this->assertTrue($tickets->canManageFileByOwner(3));
        $this->assertFalse($tickets->canManageFileByOwner(4));
    }

    public function testUploadDeleteDescSortRejectUnauthenticated(): void
    {
        $tickets = $this->makeTickets();
        $tickets->config['allowFiles'] = true;
        $tickets->authenticated = false;

        foreach (
            array(
            $tickets->fileUpload(array()),
            $tickets->fileUploadComment(array()),
            $tickets->fileDelete(1),
            $tickets->fileDesc(1, 'x'),
            $tickets->fileSort(array(1)),
            ) as $response
        ) {
            $decoded = json_decode((string)$response, true);
            $this->assertFalse($decoded['success']);
            $this->assertSame('ticket_err_access_denied', $decoded['message']);
        }
    }

    public function testGetFileCommentReturnsEmptyWhenFilesDisabled(): void
    {
        $tickets = $this->makeTickets();
        $tickets->config['allowFiles'] = false;

        $this->assertSame('', $tickets->getFileComment());
    }

    /**
     * @param array<int, string> $permissions
     */
    private function makeFiles(int $userId, bool $sudo, bool $admin, array $permissions): Files
    {
        return new Files($this->makeTickets($userId, $sudo, $admin, $permissions));
    }

    /**
     * @param array<int, string> $permissions
     */
    private function makeTickets(
        int $userId = 0,
        bool $sudo = false,
        bool $admin = false,
        array $permissions = array()
    ): Tickets {
        $modx = new \modX();
        $modx->permissionList = $permissions;
        $modx->user = new class ($userId, $sudo, $admin) {
            public $id;
            private $sudo;
            private $admin;

            public function __construct($id, $sudo, $admin)
            {
                $this->id = $id;
                $this->sudo = $sudo;
                $this->admin = $admin;
            }

            public function get($key)
            {
                if ($key === 'id') {
                    return $this->id;
                }
                if ($key === 'sudo') {
                    return $this->sudo;
                }

                return false;
            }

            public function isMember($groups)
            {
                return $this->admin && $groups === 'Administrator';
            }

            public function isAuthenticated($context)
            {
                unset($context);

                return $this->id > 0;
            }
        };

        return new Tickets($modx);
    }
}
