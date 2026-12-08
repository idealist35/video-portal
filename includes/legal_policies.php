<?php
/**
 * Authoritative UNIVEOME legal copy supplied by Uni Dragons Media.
 *
 * Keep the wording in sync with UNIVEOME_Legal_Policies.pdf. The structure is
 * separated from the template so the documents remain readable, linkable and
 * straightforward to localise when additional site languages go live.
 *
 * @return array{
 *   title: string,
 *   description: string,
 *   introduction: list<string>,
 *   sections: list<array{id: string, title: string, paragraphs: list<string>, bullets?: list<string>}>,
 *   operator_label: string,
 *   operator: string
 * }
 */
function getLegalPolicy(string $policy): array
{
    $documents = [
        'privacy-policy' => [
            'title' => 'Privacy Policy',
            'description' => 'How Uni Dragons Media collects, uses, stores and protects information when you use UNIVEOME.',
            'introduction' => [
                'This Privacy Policy explains how Uni Dragons Media (“Uni Dragons Media”, “we”, “us” or “our”) collects, uses, stores and protects information when you access or use the UNIVEOME service available through univeome.watch (the “Service”).',
                'By using the Service, you acknowledge that you have read and understood this Privacy Policy.',
            ],
            'sections' => [
                [
                    'id' => 'who-we-are',
                    'title' => 'Who We Are',
                    'paragraphs' => [
                        'The UNIVEOME service is operated by Uni Dragons Media.',
                        'Uni Dragons Media is the owner and/or authorized holder of the intellectual property rights relating to the UNIVEOME platform, audiovisual content, characters, names, trademarks, designs, graphics, software and other materials made available through the Service, except where expressly stated otherwise.',
                    ],
                ],
                [
                    'id' => 'information-we-collect',
                    'title' => 'Information We Collect',
                    'paragraphs' => [
                        'Depending on how you use the Service, we may collect:',
                    ],
                    'bullets' => [
                        'email address or other account information;',
                        'login credentials and authentication information;',
                        'subscription and transaction information;',
                        'country or region;',
                        'IP address and approximate location derived from the IP address;',
                        'device type, operating system and browser information;',
                        'information about how you interact with the Service;',
                        'viewing and playback information;',
                        'technical logs, security information and diagnostic data;',
                        'information provided when you contact customer support.',
                    ],
                    'after_bullets' => [
                        'We do not require children to provide unnecessary personal information in order to use child-oriented content.',
                    ],
                ],
                [
                    'id' => 'how-we-use-information',
                    'title' => 'How We Use Information',
                    'paragraphs' => [
                        'We may use information to provide and operate the Service; create and manage user accounts; process subscriptions and payments; provide access to content; maintain service security; prevent fraud, abuse and unauthorized access; improve the Service and user experience; provide customer support; comply with legal obligations; communicate important information relating to the Service; and enforce our Terms of Service.',
                    ],
                ],
                [
                    'id' => 'payments-and-subscriptions',
                    'title' => 'Payments and Subscriptions',
                    'paragraphs' => [
                        'Subscription price, subscription duration, billing frequency, available payment methods and cancellation procedure may vary depending on the user\'s country or region.',
                        'The applicable price, subscription period, billing terms and cancellation instructions are displayed on the advertising landing page, offer page or checkout page presented to the user before the subscription is completed.',
                        'Users should carefully review the applicable offer before completing a purchase.',
                        'Payment information may be processed by third-party payment providers. Uni Dragons Media may not directly store complete payment card details where payment processing is handled by an external payment provider.',
                    ],
                ],
                [
                    'id' => 'advertising-and-regional-offers',
                    'title' => 'Advertising and Regional Offers',
                    'paragraphs' => [
                        'The Service may be promoted through advertising landing pages operated by Uni Dragons Media or its authorized partners.',
                        'Different countries or regions may be presented with different prices, subscription periods, promotional offers or payment methods.',
                        'The terms displayed to the user immediately before purchase shall determine the applicable commercial offer.',
                    ],
                ],
                [
                    'id' => 'childrens-privacy',
                    'title' => 'Children’s Privacy',
                    'paragraphs' => [
                        'UNIVEOME may contain content intended for children and families.',
                        'Children should not independently create an account, enter payment information or provide personal information where parental or guardian consent is required by applicable law.',
                        'Where the Service is used by a child, the account and subscription should be created and controlled by a parent or legal guardian where required.',
                        'We encourage parents and guardians to supervise children\'s use of online services and to contact us if they believe that a child has provided personal information without appropriate authorization.',
                        'If we become aware that we have collected personal information from a child in circumstances where such collection was not permitted, we will take reasonable steps to delete the information, subject to applicable law.',
                    ],
                ],
                [
                    'id' => 'parents-and-guardians',
                    'title' => 'Parents and Guardians',
                    'paragraphs' => [
                        'A parent or legal guardian may contact us regarding information associated with a child\'s account; requests to correct or delete information; requests concerning parental consent; cancellation of a subscription; and questions regarding children\'s use of the Service.',
                        'We may request reasonable information to verify the identity and authority of the requesting parent or guardian before taking action.',
                    ],
                ],
                [
                    'id' => 'cookies-and-similar-technologies',
                    'title' => 'Cookies and Similar Technologies',
                    'paragraphs' => [
                        'We may use cookies and similar technologies necessary to operate the Service, maintain sessions, remember preferences, provide security and understand how the Service is used.',
                        'Where required by applicable law, non-essential cookies and similar technologies will be used only with the appropriate consent.',
                    ],
                ],
                [
                    'id' => 'sharing-of-information',
                    'title' => 'Sharing of Information',
                    'paragraphs' => [
                        'We may share information with service providers that assist us with payment processing, hosting and infrastructure, analytics, security and fraud prevention, customer support and technical operations.',
                        'We may also disclose information where required by law, legal process or a lawful governmental request.',
                        'We do not sell personal information to third parties for their independent use where prohibited by applicable law.',
                    ],
                ],
                [
                    'id' => 'international-processing',
                    'title' => 'International Processing',
                    'paragraphs' => [
                        'Depending on the location of the user and our service providers, personal information may be processed in countries other than the user\'s country of residence.',
                        'Where applicable, we will use appropriate legal mechanisms and safeguards for international transfers of personal information.',
                    ],
                ],
                [
                    'id' => 'data-security',
                    'title' => 'Data Security',
                    'paragraphs' => [
                        'We use reasonable technical and organizational measures designed to protect personal information against unauthorized access, alteration, disclosure or destruction.',
                        'However, no internet transmission or electronic storage system can be guaranteed to be completely secure.',
                    ],
                ],
                [
                    'id' => 'data-retention',
                    'title' => 'Data Retention',
                    'paragraphs' => [
                        'We retain personal information only for as long as reasonably necessary for the purposes described in this Privacy Policy, including providing the Service, maintaining business and transaction records, resolving disputes, preventing fraud and complying with legal obligations.',
                    ],
                ],
                [
                    'id' => 'your-rights',
                    'title' => 'Your Rights',
                    'paragraphs' => [
                        'Depending on your jurisdiction, you may have rights regarding your personal information, including the right to access, correction, deletion, restriction or objection to certain processing, data portability, withdrawal of consent where applicable, and lodging a complaint with a competent data protection authority.',
                        'Requests may be subject to applicable legal limitations and identity verification.',
                    ],
                ],
                [
                    'id' => 'changes-to-this-privacy-policy',
                    'title' => 'Changes to This Privacy Policy',
                    'paragraphs' => [
                        'We may update this Privacy Policy from time to time. The updated version will be published on the Service with a revised “Last Updated” date.',
                    ],
                ],
                [
                    'id' => 'contact',
                    'title' => 'Contact',
                    'paragraphs' => [
                        'For privacy-related questions or requests, please use the customer support/contact method made available on the UNIVEOME Service or the applicable subscription landing page.',
                    ],
                ],
            ],
            'operator_label' => 'Data Controller',
            'operator' => 'Uni Dragons Media',
        ],
        'terms-of-service' => [
            'title' => 'Terms of Service',
            'description' => 'The terms governing access to and use of the UNIVEOME website and streaming service.',
            'introduction' => [
                'These Terms of Service (“Terms”) govern your access to and use of the UNIVEOME website and streaming service available through univeome.watch (the “Service”), operated by Uni Dragons Media (“Uni Dragons Media”, “we”, “us” or “our”).',
                'By accessing or using the Service, you agree to these Terms.',
            ],
            'sections' => [
                [
                    'id' => 'the-service',
                    'title' => 'The Service',
                    'paragraphs' => [
                        'UNIVEOME provides access to audiovisual entertainment and streaming content, including animated series, episodes, characters, artwork and other digital content.',
                        'Content availability may vary by country, region, device, language and subscription status.',
                        'We may add, remove, modify or update content at any time.',
                    ],
                ],
                [
                    'id' => 'eligibility-and-accounts',
                    'title' => 'Eligibility and Accounts',
                    'paragraphs' => [
                        'You must provide accurate information when creating an account.',
                        'You are responsible for maintaining the confidentiality of your login credentials and for all activity conducted through your account.',
                        'If you are under the age required by applicable law to enter into a contract or create an account independently, you may use the Service only with the involvement, authorization or supervision of a parent or legal guardian where required by law.',
                    ],
                ],
                [
                    'id' => 'childrens-accounts-and-parental-responsibility',
                    'title' => 'Children’s Accounts and Parental Responsibility',
                    'paragraphs' => [
                        'UNIVEOME may provide content intended for children.',
                        'Parents and legal guardians are responsible for determining whether the Service and particular content are appropriate for their child.',
                        'Where applicable law requires parental consent for an account or processing of a child\'s personal information, such consent must be obtained before the child uses the relevant functionality.',
                        'Parents or legal guardians may contact us regarding a child\'s account, personal information, subscription or use of the Service.',
                        'We reserve the right to request reasonable verification of parental or guardian authority before disclosing, modifying or deleting account information.',
                    ],
                ],
                [
                    'id' => 'subscriptions',
                    'title' => 'Subscriptions',
                    'paragraphs' => [
                        'Certain content or features may require a paid subscription.',
                        'The subscription price, duration, billing frequency, renewal terms and cancellation method depend on the user\'s country or region and are specified on the advertising landing page, offer page or checkout page displayed to the user before purchase.',
                        'By completing a subscription purchase, the user accepts the applicable commercial terms displayed on that page.',
                        'Different users and regions may therefore receive different subscription offers.',
                    ],
                ],
                [
                    'id' => 'recurring-subscriptions',
                    'title' => 'Recurring Subscriptions',
                    'paragraphs' => [
                        'Where the applicable offer provides for recurring billing, the subscription may automatically renew for the applicable renewal period unless cancelled before the renewal date in accordance with the cancellation instructions provided with the offer.',
                        'The applicable renewal price and billing conditions will be disclosed to the user before purchase or renewal where required by applicable law.',
                    ],
                ],
                [
                    'id' => 'cancellation',
                    'title' => 'Cancellation',
                    'paragraphs' => [
                        'The method of cancelling a subscription depends on the user\'s region, payment method and applicable offer.',
                        'The applicable cancellation or unsubscribe method is displayed on the advertising landing page, subscription page, account area or other instructions provided to the user at the time of purchase.',
                        'Cancellation does not necessarily provide a refund for a period that has already been paid for, except where required by applicable law or expressly stated in the applicable offer.',
                    ],
                ],
                [
                    'id' => 'refunds-and-consumer-rights',
                    'title' => 'Refunds and Consumer Rights',
                    'paragraphs' => [
                        'Nothing in these Terms limits mandatory consumer rights that cannot legally be excluded.',
                        'Where applicable law provides a statutory right of withdrawal, refund or cancellation, such rights remain unaffected.',
                        'Any additional refund conditions applicable to a particular subscription will be displayed with the relevant offer.',
                    ],
                ],
                [
                    'id' => 'intellectual-property',
                    'title' => 'Intellectual Property',
                    'paragraphs' => [
                        'All intellectual property rights in and to the UNIVEOME Service and its content are owned by or licensed to Uni Dragons Media, unless expressly stated otherwise.',
                        'This includes, without limitation:',
                    ],
                    'bullets' => [
                        'video and audiovisual content;',
                        'episodes and series;',
                        'characters;',
                        'character names;',
                        'storylines;',
                        'scripts;',
                        'artwork and illustrations;',
                        'graphics;',
                        'logos;',
                        'trademarks and service marks;',
                        'website design;',
                        'user interface;',
                        'software;',
                        'photographs;',
                        'audio and music;',
                        'text and descriptions;',
                        'original creative concepts and materials.',
                    ],
                    'after_bullets' => [
                        'The purchase of a subscription gives the user a limited, personal, non-exclusive, non-transferable and revocable right to access and view the available content through the Service.',
                        'A subscription does not transfer ownership or copyright in any content to the user.',
                    ],
                ],
                [
                    'id' => 'prohibited-use',
                    'title' => 'Prohibited Use',
                    'paragraphs' => [
                        'You may not copy, reproduce or redistribute the content; download or record content except where expressly authorized; publicly display or commercially exploit the content; sell, sublicense, rent or transfer access to your account; share account credentials for commercial purposes; circumvent technical protection measures; reverse engineer the Service; use automated systems to scrape or copy content; remove copyright, trademark or proprietary notices; use UNIVEOME content to create competing commercial services; or use the Service for unlawful purposes.',
                        'Unauthorized use may result in suspension or termination of the account and may give rise to legal claims.',
                    ],
                ],
                [
                    'id' => 'user-generated-information',
                    'title' => 'User-Generated Information',
                    'paragraphs' => [
                        'If you submit comments, feedback, support requests or other materials to us, you represent that you have the right to submit such materials.',
                        'You grant Uni Dragons Media a non-exclusive right to use such feedback for improving the Service without obligation to compensate you, unless otherwise required by law.',
                    ],
                ],
                [
                    'id' => 'availability',
                    'title' => 'Availability',
                    'paragraphs' => [
                        'We do not guarantee that the Service will always be available, uninterrupted or error-free.',
                        'We may temporarily suspend access for maintenance, technical reasons, security reasons or circumstances beyond our reasonable control.',
                    ],
                ],
                [
                    'id' => 'third-party-services',
                    'title' => 'Third-Party Services',
                    'paragraphs' => [
                        'The Service may use third-party providers for payment processing, hosting, analytics, authentication, advertising or other technical services.',
                        'Third-party services may be subject to their own terms and privacy policies.',
                    ],
                ],
                [
                    'id' => 'account-suspension-and-termination',
                    'title' => 'Account Suspension and Termination',
                    'paragraphs' => [
                        'We may suspend or terminate an account if the user violates these Terms; the account is used fraudulently; unauthorized payment activity is detected; the user attempts to circumvent security measures; or continued access creates a security or legal risk.',
                        'Where required by applicable law, users will retain any mandatory statutory rights following termination.',
                    ],
                ],
                [
                    'id' => 'disclaimer',
                    'title' => 'Disclaimer',
                    'paragraphs' => [
                        'To the maximum extent permitted by applicable law, the Service is provided on an “as available” basis.',
                        'We do not guarantee that every item of content will remain available indefinitely or that the Service will operate without interruption.',
                        'Nothing in these Terms excludes liability that cannot legally be excluded.',
                    ],
                ],
                [
                    'id' => 'limitation-of-liability',
                    'title' => 'Limitation of Liability',
                    'paragraphs' => [
                        'To the maximum extent permitted by applicable law, Uni Dragons Media shall not be liable for indirect, incidental, special or consequential losses arising from use of the Service.',
                        'Nothing in these Terms limits liability for fraud, intentional misconduct, death or personal injury caused by negligence, or any other liability that cannot legally be limited or excluded.',
                    ],
                ],
                [
                    'id' => 'changes-to-the-service-and-terms',
                    'title' => 'Changes to the Service and Terms',
                    'paragraphs' => [
                        'We may modify the Service and these Terms from time to time.',
                        'The current version will be published on the Service.',
                        'Where legally required, material changes will be communicated to users in an appropriate manner.',
                    ],
                ],
                [
                    'id' => 'governing-law-and-consumer-rights',
                    'title' => 'Governing Law and Consumer Rights',
                    'paragraphs' => [
                        'These Terms are subject to the laws applicable to the relationship between the user and Uni Dragons Media.',
                        'Nothing in these Terms deprives consumers of mandatory protections provided by the laws of their country of residence.',
                    ],
                ],
                [
                    'id' => 'contact',
                    'title' => 'Contact',
                    'paragraphs' => [
                        'For questions regarding these Terms, subscriptions, cancellation or copyright matters, please use the customer support/contact method provided on the UNIVEOME Service or the applicable subscription landing page.',
                    ],
                ],
            ],
            'operator_label' => 'Service Operator / Rights Holder',
            'operator' => 'Uni Dragons Media',
        ],
    ];

    if (!isset($documents[$policy])) {
        throw new InvalidArgumentException('Unknown legal policy: ' . $policy);
    }

    return $documents[$policy];
}
