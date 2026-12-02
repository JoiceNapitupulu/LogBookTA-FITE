<?php

namespace Tests\Unit;

use App\Models\ProposalTa;
use App\Models\UjianTa;
use PHPUnit\Framework\TestCase;

class ProposalDocumentTypeTest extends TestCase
{
    public function test_legacy_proposal_records_are_classified_as_topic_proposals(): void
    {
        $proposal = new ProposalTa([
            'file_proposal' => 'proposals/topik.pdf',
            'status' => 'lolos',
        ]);

        $this->assertSame(ProposalTa::DOKUMEN_PROPOSAL_TOPIK, $proposal->jenis_dokumen);
        $this->assertSame('lolos', $proposal->status);
    }

    public function test_legacy_seminar_proposal_exam_is_classified_as_formal_proposal_only(): void
    {
        $sempro = new UjianTa(['jenis_ujian' => 'seminar_proposal']);
        $ta1 = new UjianTa(['jenis_ujian' => 'seminar_ta_1']);

        $this->assertSame(UjianTa::DOKUMEN_PROPOSAL_FORMAL, $sempro->jenis_dokumen);
        $this->assertNull($ta1->jenis_dokumen);
    }
}
