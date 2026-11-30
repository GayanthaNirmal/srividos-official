<?php
/**
 * What the demo installs.
 *
 * Kept apart from the importer so the content can be swapped for a client's own
 * starter library without touching the machinery that puts it in place.
 *
 * @package SriVideos
 */

defined( 'ABSPATH' ) || exit;

/**
 * Video files bundled with the theme, in assets/videos.
 *
 * @return string[]
 */
function sri_videos_demo_files() {
	return array(
		'2801-360.mp4',
		'44119-360.mp4',
		'50406-360.mp4',
		'50415-360.mp4',
		'50422-360.mp4',
		'6102-360.mp4',
		'preview-h264.mp4',
		'wm-preview-1.mp4',
		'wm-preview-2.mp4',
	);
}

/**
 * The starter subjects.
 *
 * @return array
 */
function sri_videos_demo_subjects() {
	return array(
		array(
			'slug'     => 'combined-maths',
			'name'     => __( 'Combined Maths', 'sri-videos' ),
			'blurb'    => __( 'Pure and applied theory, revision and full paper classes.', 'sri-videos' ),
			'featured' => true,
			'file'     => '50422-360.mp4',
		),
		array(
			'slug'     => 'physics',
			'name'     => __( 'Physics', 'sri-videos' ),
			'blurb'    => __( 'Mechanics to modern physics, unit by unit.', 'sri-videos' ),
			'featured' => false,
			'file'     => '2801-360.mp4',
		),
		array(
			'slug'     => 'chemistry',
			'name'     => __( 'Chemistry', 'sri-videos' ),
			'blurb'    => __( 'Organic, physical and inorganic theory.', 'sri-videos' ),
			'featured' => false,
			'file'     => '50406-360.mp4',
		),
		array(
			'slug'     => 'biology',
			'name'     => __( 'Biology', 'sri-videos' ),
			'blurb'    => __( 'Full syllabus with past paper discussions.', 'sri-videos' ),
			'featured' => false,
			'file'     => '44119-360.mp4',
		),
		array(
			'slug'     => 'ict',
			'name'     => __( 'ICT', 'sri-videos' ),
			'blurb'    => __( 'Programming, databases and networking.', 'sri-videos' ),
			'featured' => false,
			'file'     => '6102-360.mp4',
		),
		array(
			'slug'     => 'accounting',
			'name'     => __( 'Accounting', 'sri-videos' ),
			'blurb'    => __( 'Accounts, costing and business studies.', 'sri-videos' ),
			'featured' => false,
			'file'     => '50415-360.mp4',
		),
	);
}

/**
 * The starter videos.
 *
 * @return array
 */
function sri_videos_demo_videos() {
	return array(
		array(
			'title'    => __( 'Differentiation - Part 01', 'sri-videos' ),
			'subject'  => 'combined-maths',
			'teacher'  => __( 'Nuwan Perera Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 04', 'sri-videos' ),
			'badge'    => __( 'New', 'sri-videos' ),
			'duration' => '1:12:40',
			'access'   => 'paid',
			'file'     => '50422-360.mp4',
			'excerpt'  => __( 'First derivative principles, standard results and the chain rule, worked the way they are asked in the paper.', 'sri-videos' ),
			'points'   => array(
				__( 'Derivative from first principles - 6 worked examples', 'sri-videos' ),
				__( 'Chain, product and quotient rules with paper-style sums', 'sri-videos' ),
				__( 'Past paper questions discussed at the end', 'sri-videos' ),
				__( 'Downloadable note PDF attached with the lesson', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Projectile Motion', 'sri-videos' ),
			'subject'  => 'physics',
			'teacher'  => __( 'Kasun Silva Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 09', 'sri-videos' ),
			'badge'    => '',
			'duration' => '58:12',
			'access'   => 'paid',
			'file'     => '2801-360.mp4',
			'excerpt'  => __( 'Horizontal and inclined projection, range and maximum height, plus the shortcuts that save time in the paper.', 'sri-videos' ),
			'points'   => array(
				__( 'Horizontal, angular and inclined-plane projection', 'sri-videos' ),
				__( 'Range, time of flight and maximum height derivations', 'sri-videos' ),
				__( '12 shortcuts for the theory paper', 'sri-videos' ),
				__( 'Structured essay question fully worked out', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Organic Chemistry - Alkenes', 'sri-videos' ),
			'subject'  => 'chemistry',
			'teacher'  => __( 'Ruwan Jayasinghe Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 11', 'sri-videos' ),
			'badge'    => __( 'Popular', 'sri-videos' ),
			'duration' => '1:04:05',
			'access'   => 'paid',
			'file'     => '50406-360.mp4',
			'excerpt'  => __( 'Every alkene reaction in the syllabus in one class, with the reaction map to memorise before the paper.', 'sri-videos' ),
			'points'   => array(
				__( 'Full alkene reaction map on one page', 'sri-videos' ),
				__( 'Markovnikov and anti-Markovnikov addition', 'sri-videos' ),
				__( 'Mechanism drawing, step by step', 'sri-videos' ),
				__( 'Common mistakes marked in past answer scripts', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Genetics - Mendel Laws', 'sri-videos' ),
			'subject'  => 'biology',
			'teacher'  => __( 'Chamari Fernando Miss', 'sri-videos' ),
			'label'    => __( 'Theory Class 06', 'sri-videos' ),
			'badge'    => '',
			'duration' => '49:31',
			'access'   => 'paid',
			'file'     => '44119-360.mp4',
			'excerpt'  => __( 'Monohybrid and dihybrid crosses from zero, with a method that keeps the working easy to mark.', 'sri-videos' ),
			'points'   => array(
				__( 'Monohybrid and dihybrid crosses from zero', 'sri-videos' ),
				__( 'Punnett square shortcut method', 'sri-videos' ),
				__( 'Test cross and back cross problems', 'sri-videos' ),
				__( 'Recent essay questions discussed', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Revision Paper 12 - Full Discussion', 'sri-videos' ),
			'subject'  => 'combined-maths',
			'teacher'  => __( 'Nuwan Perera Sir', 'sri-videos' ),
			'label'    => __( 'Paper Class 12', 'sri-videos' ),
			'badge'    => __( 'Paper Class', 'sri-videos' ),
			'duration' => '2:03:18',
			'access'   => 'paid',
			'file'     => 'wm-preview-1.mp4',
			'excerpt'  => __( 'The complete discussion of Revision Paper 12, with marking scheme notes so you know where the marks fall.', 'sri-videos' ),
			'points'   => array(
				__( 'All questions answered with reasoning', 'sri-videos' ),
				__( 'Structured questions with the marking scheme', 'sri-videos' ),
				__( 'Both essay questions worked on the board', 'sri-videos' ),
				__( 'Paper PDF included with the class', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Database Normalization', 'sri-videos' ),
			'subject'  => 'ict',
			'teacher'  => __( 'Sahan Bandara Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 08', 'sri-videos' ),
			'badge'    => __( 'New', 'sri-videos' ),
			'duration' => '55:47',
			'access'   => 'paid',
			'file'     => '6102-360.mp4',
			'excerpt'  => __( 'One messy table walked through 1NF, 2NF and 3NF together, exactly like the question that comes every year.', 'sri-videos' ),
			'points'   => array(
				__( '1NF, 2NF and 3NF on a single worked table', 'sri-videos' ),
				__( 'Partial and transitive dependency spotted quickly', 'sri-videos' ),
				__( 'ER diagram to table conversion', 'sri-videos' ),
				__( 'Past paper normalization question solved', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Manufacturing Accounts', 'sri-videos' ),
			'subject'  => 'accounting',
			'teacher'  => __( 'Dilan Weerasooriya Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 07', 'sri-videos' ),
			'badge'    => '',
			'duration' => '1:18:22',
			'access'   => 'paid',
			'file'     => '50415-360.mp4',
			'excerpt'  => __( 'Prime cost to cost of goods manufactured line by line, then a full account from raw trial balance figures.', 'sri-videos' ),
			'points'   => array(
				__( 'Prime cost to cost of production, line by line', 'sri-videos' ),
				__( 'Work in progress adjustments', 'sri-videos' ),
				__( 'Full account prepared from a trial balance', 'sri-videos' ),
				__( 'Answer layout that gets full presentation marks', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Electromagnetism - Introduction', 'sri-videos' ),
			'subject'  => 'physics',
			'teacher'  => __( 'Kasun Silva Sir', 'sri-videos' ),
			'label'    => __( 'Free Sample Class', 'sri-videos' ),
			'badge'    => '',
			'duration' => '32:10',
			'access'   => 'free',
			'file'     => '50415-360.mp4',
			'excerpt'  => __( 'A free sample class so you can see how the lessons are taught before paying for anything.', 'sri-videos' ),
			'points'   => array(
				__( 'Magnetic field and flux from the beginning', 'sri-videos' ),
				__( 'Right hand rule with three board examples', 'sri-videos' ),
				__( 'No payment needed - watch the full class free', 'sri-videos' ),
				__( 'Same teaching style as every paid class', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Mole Concept - Quick Revision', 'sri-videos' ),
			'subject'  => 'chemistry',
			'teacher'  => __( 'Ruwan Jayasinghe Sir', 'sri-videos' ),
			'label'    => __( 'Free Revision', 'sri-videos' ),
			'badge'    => '',
			'duration' => '26:44',
			'access'   => 'free',
			'file'     => 'preview-h264.mp4',
			'excerpt'  => __( 'Moles, molar mass, limiting reagent and percentage yield, all in one sitting before your next paper.', 'sri-videos' ),
			'points'   => array(
				__( 'Mole, molar mass and Avogadro number recap', 'sri-videos' ),
				__( 'Limiting reagent problems solved fast', 'sri-videos' ),
				__( 'Percentage yield and purity sums', 'sri-videos' ),
				__( 'Free for every registered student', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Human Digestive System', 'sri-videos' ),
			'subject'  => 'biology',
			'teacher'  => __( 'Chamari Fernando Miss', 'sri-videos' ),
			'label'    => __( 'Theory Class 14', 'sri-videos' ),
			'badge'    => '',
			'duration' => '1:02:19',
			'access'   => 'paid',
			'file'     => 'wm-preview-2.mp4',
			'excerpt'  => __( 'The whole digestive system with labelled diagrams drawn live, plus the enzyme table to memorise.', 'sri-videos' ),
			'points'   => array(
				__( 'Labelled diagrams drawn live', 'sri-videos' ),
				__( 'Complete enzyme and secretion table', 'sri-videos' ),
				__( 'Absorption and assimilation explained simply', 'sri-videos' ),
				__( 'Structured essay question practice', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Python Loops and Functions', 'sri-videos' ),
			'subject'  => 'ict',
			'teacher'  => __( 'Sahan Bandara Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 12', 'sri-videos' ),
			'badge'    => __( 'Popular', 'sri-videos' ),
			'duration' => '1:09:03',
			'access'   => 'paid',
			'file'     => '50406-360.mp4',
			'excerpt'  => __( 'Loops, nested loops and user defined functions coded live from an empty editor.', 'sri-videos' ),
			'points'   => array(
				__( 'for and while loops coded live', 'sri-videos' ),
				__( 'Nested loops with pattern printing questions', 'sri-videos' ),
				__( 'User defined functions and parameters', 'sri-videos' ),
				__( 'Pseudocode to code conversion practice', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Bank Reconciliation Statement', 'sri-videos' ),
			'subject'  => 'accounting',
			'teacher'  => __( 'Dilan Weerasooriya Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 05', 'sri-videos' ),
			'badge'    => '',
			'duration' => '47:55',
			'access'   => 'paid',
			'file'     => '50422-360.mp4',
			'excerpt'  => __( 'Adjusted cash book and the reconciliation statement prepared together, the way the marking scheme wants.', 'sri-videos' ),
			'points'   => array(
				__( 'Adjusted cash book prepared first', 'sri-videos' ),
				__( 'Unpresented and uncredited cheques', 'sri-videos' ),
				__( 'Bank errors and standing orders', 'sri-videos' ),
				__( 'Complete past paper question worked out', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Integration by Parts', 'sri-videos' ),
			'subject'  => 'combined-maths',
			'teacher'  => __( 'Nuwan Perera Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 18', 'sri-videos' ),
			'badge'    => '',
			'duration' => '1:06:12',
			'access'   => 'paid',
			'file'     => '6102-360.mp4',
			'excerpt'  => __( 'The selection rule, repeated integration by parts and the circular case that most students get stuck on.', 'sri-videos' ),
			'points'   => array(
				__( 'Selection rule explained', 'sri-videos' ),
				__( 'Repeated and circular integration by parts', 'sri-videos' ),
				__( 'Definite integral applications', 'sri-videos' ),
				__( 'Ten paper-level sums worked out', 'sri-videos' ),
			),
		),
		array(
			'title'    => __( 'Thermodynamics - Gas Laws', 'sri-videos' ),
			'subject'  => 'physics',
			'teacher'  => __( 'Kasun Silva Sir', 'sri-videos' ),
			'label'    => __( 'Theory Class 16', 'sri-videos' ),
			'badge'    => '',
			'duration' => '1:14:38',
			'access'   => 'paid',
			'file'     => '44119-360.mp4',
			'excerpt'  => __( 'Ideal gas equation, isothermal and adiabatic processes, and the first law applied to every process type.', 'sri-videos' ),
			'points'   => array(
				__( 'Ideal gas equation and kinetic theory', 'sri-videos' ),
				__( 'Isothermal, adiabatic and isobaric processes', 'sri-videos' ),
				__( 'First law applied to each process', 'sri-videos' ),
				__( 'Graph questions from past papers', 'sri-videos' ),
			),
		),
	);
}

/**
 * Starter reviews.
 *
 * Demo content, exactly like the sample videos: replace them with what your own
 * students actually said, or clear the lot from Videos → Demo content.
 *
 * @return array
 */
function sri_videos_demo_reviews() {
	return array(
		array(
			'name'   => 'Dinithi Rajapaksha',
			'role'   => __( 'A/L 2026 · Biology', 'sri-videos' ),
			'rating' => 5,
			'text'   => __( 'I missed two weeks of class when I was sick and caught up in three evenings. Being able to pause and rewind the hard parts is the whole reason I passed my term test.', 'sri-videos' ),
		),
		array(
			'name'   => 'Sahan Wickramasinghe',
			'role'   => __( 'A/L 2025 · Combined Maths', 'sri-videos' ),
			'rating' => 5,
			'text'   => __( 'The paper class discussions are worth it on their own. Sir works every question on the board and explains where the marks actually come from.', 'sri-videos' ),
		),
		array(
			'name'   => 'Hasini Perera',
			'role'   => __( 'A/L 2026 · Chemistry', 'sri-videos' ),
			'rating' => 4,
			'text'   => __( 'Very clear explanations and the notes come with every class. I would like a few more revision papers, but the theory classes are excellent.', 'sri-videos' ),
		),
		array(
			'name'   => 'Ravindu Fernando',
			'role'   => __( 'A/L 2025 · Physics', 'sri-videos' ),
			'rating' => 5,
			'text'   => __( 'No travelling to Colombo every weekend. I watch on my phone in the evening and rewatch the tricky units before a test.', 'sri-videos' ),
		),
		array(
			'name'   => 'Nethmi Jayawardena',
			'role'   => __( 'A/L 2026 · ICT', 'sri-videos' ),
			'rating' => 5,
			'text'   => __( 'One payment for everything was the part that convinced my parents. My whole class ended up joining after I showed them.', 'sri-videos' ),
		),
	);
}

/**
 * Starter paid students for the header panel.
 *
 * Demo content like everything else here: replace them with the real list, or clear
 * the lot from Videos → Demo content.
 *
 * @return array
 */
function sri_videos_demo_members() {
	return array(
		array( 'Dinithi Rajapaksha',   __( 'All Access', 'sri-videos' ),   __( 'Paid for the full year, watching Biology daily.', 'sri-videos' ) ),
		array( 'Sahan Wickramasinghe', __( 'All Access', 'sri-videos' ),   __( 'Combined Maths paper classes.', 'sri-videos' ) ),
		array( 'Hasini Perera',        __( 'All Access', 'sri-videos' ),   __( 'Joined for Chemistry revision.', 'sri-videos' ) ),
		array( 'Ravindu Fernando',     __( 'Term Pass', 'sri-videos' ),    __( 'Physics only, watches on the phone.', 'sri-videos' ) ),
		array( 'Nethmi Jayawardena',   __( 'All Access', 'sri-videos' ),   __( 'ICT, brought four friends with her.', 'sri-videos' ) ),
		array( 'Tharindu Bandara',     __( 'Term Pass', 'sri-videos' ),    __( 'Accounting, paid at the start of the term.', 'sri-videos' ) ),
		array( 'Ishara Madushani',     __( 'All Access', 'sri-videos' ),   __( 'Repeats the theory classes before every test.', 'sri-videos' ) ),
		array( 'Kavindu Senanayake',   __( 'Single Subject', 'sri-videos' ), __( 'Combined Maths, upgrading next month.', 'sri-videos' ) ),
		array( 'Amaya Thennakoon',     __( 'All Access', 'sri-videos' ),   __( 'Watches from Kandy, never misses a class.', 'sri-videos' ) ),
		array( 'Yasiru Peiris',        __( 'Term Pass', 'sri-videos' ),    __( 'Physics and Chemistry, paid by bank deposit.', 'sri-videos' ) ),
	);
}

/**
 * Starter comments, spread across the videos.
 *
 * Keyed by how far down the video list they go, so every video does not end up
 * with the same conversation.
 *
 * @return array
 */
function sri_videos_demo_comments() {
	return array(
		array( 'Kavindu S', __( 'Sir, can you please do a class on the harder past paper questions from this unit?', 'sri-videos' ) ),
		array( 'Amaya T', __( 'Watched this twice. The second half finally made it click for me, thank you.', 'sri-videos' ) ),
		array( 'Ishara M', __( 'Is the note PDF for this class the same one given in the hall?', 'sri-videos' ) ),
		array( 'Thisuri K', __( 'The board work is so clear on my phone. No need to squint like in the back row.', 'sri-videos' ) ),
		array( 'Yasiru P', __( 'Please upload the next part soon, waiting for it before the term test.', 'sri-videos' ) ),
		array( 'Senuri D', __( 'The worked examples at the end are the most useful part for me.', 'sri-videos' ) ),
	);
}

/**
 * The pages the demo creates, beyond the home page.
 *
 * @return array Slug => title and content.
 */
function sri_videos_demo_pages() {
	$para = static function ( $text ) {
		return '<!-- wp:paragraph --><p>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
	};

	return array(
		'faq'            => array(
			'title'   => __( 'FAQ', 'sri-videos' ),
			'content' => $para( __( 'Answers to the questions students ask most often. Replace this text with your own.', 'sri-videos' ) ),
		),
		'how-to-pay'     => array(
			'title'   => __( 'How to Pay', 'sri-videos' ),
			'content' => $para( __( 'Explain here how a student pays and how long it takes for the videos to open.', 'sri-videos' ) ),
		),
		'refund-policy'  => array(
			'title'   => __( 'Refund Policy', 'sri-videos' ),
			'content' => $para( __( 'Set out when a payment can be refunded and how a student asks for one.', 'sri-videos' ) ),
		),
		'privacy-notice' => array(
			'title'   => __( 'Privacy', 'sri-videos' ),
			'content' => $para( __( 'Say what you collect, why you collect it and who else sees it.', 'sri-videos' ) ),
		),
		'terms'          => array(
			'title'   => __( 'Terms & Conditions', 'sri-videos' ),
			'content' => $para( __( 'The rules a student agrees to when they buy access. Written by you, not by a theme.', 'sri-videos' ) ),
		),
	);
}
