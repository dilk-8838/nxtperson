<?php

namespace App\Services;

class PolicyRegistryService
{
    /**
     * Authoritative registry of the 15 proposed Nxtperson Policies & Compliance documents.
     * All entries remain 'draft' until explicit legal and owner sign-off.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return [
            // GENERAL (5)
            [
                'slug' => 'terms-and-conditions',
                'category' => 'general',
                'category_label' => 'General',
                'title' => 'Terms & Conditions',
                'summary' => 'Platform usage rules, stakeholder account responsibilities, and acceptable conduct across Nxtperson portals.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'scope', 'title' => 'Scope & Platform Access', 'body' => 'Draft framework governing access to Nxtperson digital portals across Agriculture, IT & Technology, and Food Packaging.'],
                    ['id' => 'accounts', 'title' => 'Account & Role Responsibilities', 'body' => 'Users are responsible for safeguarding credentials and acting strictly within their authorized organization and role permissions.'],
                    ['id' => 'legal-review', 'title' => 'Pending Legal Decisions', 'body' => 'Governing law, jurisdiction, limitation of liability, and effective date require legal counsel approval before publication.'],
                ],
            ],
            [
                'slug' => 'privacy-policy',
                'category' => 'general',
                'category_label' => 'General',
                'title' => 'Privacy Policy',
                'summary' => 'Draft overview of data collection, purpose limitation, access controls, and retention aligned with Indian operating context.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'collection', 'title' => 'Information Collected', 'body' => 'Account identity, contact details, organization memberships, and operational records required to deliver requested platform workflows.'],
                    ['id' => 'security', 'title' => 'Protection & Access', 'body' => 'Role-based authorization, tenant isolation, and encrypted backup workflows help protect personal and organizational records.'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Data fiduciary details, retention schedules, DPDP Act notices, and grievance officer contact require legal approval.'],
                ],
            ],
            [
                'slug' => 'cookie-policy',
                'category' => 'general',
                'category_label' => 'General',
                'title' => 'Cookie Policy',
                'summary' => 'Draft explanation of essential session, CSRF, and locale-preference cookies used on the website.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'essential', 'title' => 'Essential Cookies', 'body' => 'Used strictly for authenticated session management, CSRF protection, and saving selected display language (EN/HI/GU).'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Consent banner requirements and any future third-party analytics disclosure require approval before deployment.'],
                ],
            ],
            [
                'slug' => 'disclaimer',
                'category' => 'general',
                'category_label' => 'General',
                'title' => 'Disclaimer',
                'summary' => 'Draft notice clarifying informational guidance, third-party listings, and advisory boundaries.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'general', 'title' => 'Informational Content', 'body' => 'Market prices, weather summaries, and advisory materials are informational aids and do not replace independent professional or statutory judgment.'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Warranty exclusions and external link liability wording require legal review.'],
                ],
            ],
            [
                'slug' => 'regulatory-compliance',
                'category' => 'general',
                'category_label' => 'General',
                'title' => 'Regulatory Compliance',
                'summary' => 'Draft framework summarizing applicable Indian regulatory review tracks across Nxtperson verticals.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'framework', 'title' => 'Compliance Governance', 'body' => 'Nxtperson tracks applicable corporate, tax, food-safety, and agricultural compliance requirements prior to commercial activation.'],
                    ['id' => 'pending', 'title' => 'Pending Legal & CA Sign-Off', 'body' => 'CIN/GST/FSSAI/statutory registration disclosures and filing obligations must be supplied and verified by qualified counsel and CA.'],
                ],
            ],

            // COMMERCIAL (5)
            [
                'slug' => 'cancellation-policy',
                'category' => 'commercial',
                'category_label' => 'Commercial',
                'title' => 'Cancellation Policy',
                'summary' => 'Draft rules governing order and purchase-order cancellation requests prior to dispatch.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'workflow', 'title' => 'Cancellation Requests', 'body' => 'Order and PO cancellation requests are handled through authorized platform workflows rather than informal changes.'],
                    ['id' => 'pending', 'title' => 'Pending Business & Legal Decisions', 'body' => 'Cancellation cutoff windows, two-party approval thresholds, and any applicable charges require owner and CA approval.'],
                ],
            ],
            [
                'slug' => 'return-refund-replacement-policy',
                'category' => 'commercial',
                'category_label' => 'Commercial',
                'title' => 'Return, Refund & Replacement Policy',
                'summary' => 'Draft structure for return inspection, compensating inventory adjustments, and multi-stage refund approvals.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'process', 'title' => 'Inspection & Approval', 'body' => 'Returned items follow recorded physical inspection before any replacement or approved refund processing.'],
                    ['id' => 'pending', 'title' => 'Pending Business & CA Decisions', 'body' => 'Return eligibility windows, refund timelines, restocking rules, and tax-note adjustments await owner and CA approval.'],
                ],
            ],
            [
                'slug' => 'shipping-delivery-policy',
                'category' => 'commercial',
                'category_label' => 'Commercial',
                'title' => 'Shipping & Delivery Policy',
                'summary' => 'Draft framework covering dispatch documentation, custody handover, and delivery evidence.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'handover', 'title' => 'Dispatch & Receipt Evidence', 'body' => 'Shipments rely on structured dispatch records, GRN verification, and delivery evidence to establish accepted quantities.'],
                    ['id' => 'pending', 'title' => 'Pending Business Decisions', 'body' => 'Freight responsibility, transit-loss rules, and delivery SLA terms require commercial and legal approval.'],
                ],
            ],
            [
                'slug' => 'payment-settlement-policy',
                'category' => 'commercial',
                'category_label' => 'Commercial',
                'title' => 'Payment & Settlement Policy',
                'summary' => 'Draft overview of payment recording, invoice reconciliation, and separated financial approvals.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'controls', 'title' => 'Financial Controls', 'body' => 'Payments, invoice adjustments, and refunds are recorded in auditable ledgers with separation of duties between preparers and approvers.'],
                    ['id' => 'pending', 'title' => 'Pending CA & Legal Decisions', 'body' => 'Settlement cycles, GST/TDS/TCS rules, accepted payment rails, and credit terms await formal CA sign-off.'],
                ],
            ],
            [
                'slug' => 'dispute-resolution-grievance-policy',
                'category' => 'commercial',
                'category_label' => 'Commercial',
                'title' => 'Dispute Resolution & Grievance Policy',
                'summary' => 'Draft escalation process for commercial disputes, quality disagreements, and user grievances.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'escalation', 'title' => 'Structured Dispute Logging', 'body' => 'Disputes are logged with supporting evidence and resolved through documented multi-party review.'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Designated Grievance Officer name/contact, statutory acknowledgement/resolution timelines, and arbitration forum require legal approval.'],
                ],
            ],

            // INDUSTRY-SPECIFIC (5)
            [
                'slug' => 'agricultural-product-input-safety',
                'category' => 'industry',
                'category_label' => 'Industry-Specific',
                'title' => 'Agricultural Product & Input Safety',
                'summary' => 'Draft policy outline for agricultural input listings, lot traceability, and safe handling disclosures.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'traceability', 'title' => 'Quality & Lot Records', 'body' => 'Platform workflows support structured batch/lot tracking and quality inspection documentation.'],
                    ['id' => 'pending', 'title' => 'Pending Regulatory Review', 'body' => 'Applicable Insecticides Act, Seed Act, and Fertilizer Control Order obligations require qualified legal review.'],
                ],
            ],
            [
                'slug' => 'food-packaging-safety-hygiene',
                'category' => 'industry',
                'category_label' => 'Industry-Specific',
                'title' => 'Food Packaging Safety & Hygiene',
                'summary' => 'Draft policy outline for food-contact packaging specification confirmation and hygiene practices.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'specs', 'title' => 'SKU-Level Confirmation', 'body' => 'Specific food-contact suitability and material compliance documents must be verified per SKU prior to commercial supply.'],
                    ['id' => 'pending', 'title' => 'Pending Regulatory Review', 'body' => 'FSSAI packaging regulation references and testing-certificate requirements await legal confirmation.'],
                ],
            ],
            [
                'slug' => 'it-services-data-security',
                'category' => 'industry',
                'category_label' => 'Industry-Specific',
                'title' => 'IT Services & Data Security',
                'summary' => 'Draft security principles for custom software, cloud deployments, access control, and incident response.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'principles', 'title' => 'Security Baseline', 'body' => 'Services emphasize least-privilege access, encrypted backups, audit logging, and controlled release processes.'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Formal SLA commitments, incident-notification windows, and IP ownership clauses require contract approval.'],
                ],
            ],
            [
                'slug' => 'environmental-sustainability-policy',
                'category' => 'industry',
                'category_label' => 'Industry-Specific',
                'title' => 'Environmental & Sustainability Policy',
                'summary' => 'Draft commitment framework reflecting Nxtperson\'s People, Profit & Planet philosophy.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'direction', 'title' => 'Operational Direction', 'body' => 'Encourages responsible resource utilization, plant-based packaging options, and digital paperwork reduction where practical.'],
                    ['id' => 'pending', 'title' => 'Pending Verification', 'body' => 'Any measurable emissions targets, recyclability claims, or third-party certifications require verified evidence before publication.'],
                ],
            ],
            [
                'slug' => 'supplier-distributor-compliance',
                'category' => 'industry',
                'category_label' => 'Industry-Specific',
                'title' => 'Supplier & Distributor Compliance',
                'summary' => 'Draft verification, contract validity, and suspension standards for suppliers and distributors.',
                'status' => 'draft',
                'sections' => [
                    ['id' => 'verification', 'title' => 'Verified Badge Eligibility', 'body' => 'Only internal contracted distributors with approved verification, active non-expired contracts, and non-suspended status qualify for the NxtPerson Verified badge.'],
                    ['id' => 'pending', 'title' => 'Pending Legal Decisions', 'body' => 'Vendor onboarding checklists, code of conduct, audit rights, and termination clauses require legal review.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function groupedByCategory(): array
    {
        $grouped = [
            'General' => [],
            'Commercial' => [],
            'Industry-Specific' => [],
        ];

        foreach ($this->all() as $policy) {
            $grouped[$policy['category_label']][] = $policy;
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        foreach ($this->all() as $policy) {
            if ($policy['slug'] === $slug) {
                return $policy;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function related(string $slug): array
    {
        $current = $this->findBySlug($slug);
        if (! $current) {
            return [];
        }

        return array_values(array_filter(
            $this->all(),
            fn (array $p): bool => $p['category'] === $current['category'] && $p['slug'] !== $slug
        ));
    }
}
