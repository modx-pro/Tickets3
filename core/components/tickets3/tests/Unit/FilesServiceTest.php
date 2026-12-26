<?php

declare(strict_types=1);

namespace ModxPro\Tickets3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tickets3\Service\Files;
use Tickets3\Tickets3;

require_once dirname(__DIR__, 2) . '/model/tickets3/tickets3.class.php';

final class FilesServiceTest extends TestCase
{
    public function testFacadeKeepsPublicFileSignatures(): void
    {
        $tickets3 = $this->makeTickets3();

        $this->assertTrue(method_exists($tickets3, 'canManageFileByOwner'));
        $this->assertTrue(method_exists($tickets3, 'canManageFile'));
        $this->assertTrue(method_exists($tickets3, 'getFileComment'));
        $this->assertTrue(method_exists($tickets3, 'decorateFileItem'));
        $this->assertTrue(method_exists($tickets3, 'fileUpload'));
        $this->assertTrue(method_exists($tickets3, 'fileUploadComment'));
        $this->assertTrue(method_exists($tickets3, 'fileDelete'));
        $this->assertTrue(method_exists($tickets3, 'fileDesc'));
        $this->assertTrue(method_exists($tickets3, 'fileSort'));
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
        $tickets3 = $this->makeTickets3();
        $tickets3->modx->user = null;
        $files = new Files($tickets3);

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
        $tickets3 = $this->makeTickets3(3, false, false, array());
        $item = $tickets3->decorateFileItem(array('file' => 'a.jpg', 'thumb' => ''));

        $this->assertSame('a.jpg', $item['file_preview']);
        $this->assertTrue($tickets3->canManageFileByOwner(3));
        $this->assertFalse($tickets3->canManageFileByOwner(4));
    }

    public function testUploadDeleteDescSortRejectUnauthenticated(): void
    {
        $tickets3 = $this->makeTickets3();
        $tickets3->config['allowFiles'] = true;
        $tickets3->authenticated = false;

        foreach (
            array(
            $tickets3->fileUpload(array()),
            $tickets3->fileUploadComment(array()),
            $tickets3->fileDelete(1),
            $tickets3->fileDesc(1, 'x'),
            $tickets3->fileSort(array(1)),
            ) as $response
        ) {
            $decoded = json_decode((string)$response, true);
            $this->assertFalse($decoded['success']);
            $this->assertSame('ticket_err_access_denied', $decoded['message']);
        }
    }

    public function testGetFileCommentReturnsEmptyWhenFilesDisabled(): void
    {
        $tickets3 = $this->makeTickets3();
        $tickets3->config['allowFiles'] = false;

        $this->assertSame('', $tickets3->getFileComment());
    }

    /**
     * @param array<int, string> $permissions
     */
    private function makeFiles(int $userId, bool $sudo, bool $admin, array $permissions): Files
    {
        return new Files($this->makeTickets3($userId, $sudo, $admin, $permissions));
    }

    /**
     * @param array<int, string> $permissions
     */
    private function makeTickets3(
        int $userId = 0,
        bool $sudo = false,
        bool $admin = false,
        array $permissions = array()
    ): Tickets3 {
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

        return new Tickets3($modx);
    }
}
