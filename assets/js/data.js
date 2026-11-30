/* ==========================================================================
   Sri-Videos Official - demo content
   Swap VIDEOS / LESSONS with real data (or an API response) later on.
   ========================================================================== */

const V = "assets/videos/";

/* One payment opens every video on the site - there is no per lesson or per
   subject price. A lesson only says whether it is free to watch without paying. */
const ACCESS = {
  price: 99,
  was: 1999,
  label: "All Access"
};

const CATEGORIES = [
  {
    id: "combined-maths",
    name: "Combined Maths",
    blurb: "Pure & Applied theory, revision and full paper classes. Every class Rs. 99.00.",
    poster: V + "50422-360.mp4",
    featured: true
  },
  { id: "physics",   name: "Physics",   blurb: "Mechanics to modern physics, unit by unit.", poster: V + "2801-360.mp4" },
  { id: "chemistry", name: "Chemistry", blurb: "Organic, physical and inorganic theory.",    poster: V + "50406-360.mp4" },
  { id: "biology",   name: "Biology",   blurb: "Full syllabus with past paper discussions.", poster: V + "44119-360.mp4" },
  { id: "ict",       name: "ICT",       blurb: "Programming, databases and networking.",     poster: V + "6102-360.mp4" },
  { id: "accounting",name: "Accounting",blurb: "Accounts, costing and business studies.",    poster: V + "50415-360.mp4" }
];

const LESSONS = [
  {
    id: "cm-01",
    title: "Differentiation - Part 01",
    cat: "combined-maths",
    teacher: "Nuwan Perera Sir",
    free: false,
    duration: "1:12:40",
    lesson: "Theory Class 04",
    badge: "New",
    src: V + "50422-360.mp4",
    desc: "First derivative principles, standard results and the chain rule, worked through the exact way they are asked in the A/L paper. Full board work included, so you can copy the notes straight into your book.",
    points: [
      "Derivative from first principles - 6 worked examples",
      "Chain, product and quotient rules with paper-style sums",
      "Past paper questions from 2019 - 2024 discussed at the end",
      "Downloadable note PDF attached with the lesson"
    ]
  },
  {
    id: "ph-01",
    title: "Projectile Motion",
    cat: "physics",
    teacher: "Kasun Silva Sir",
    free: false,
    duration: "58:12",
    lesson: "Theory Class 09",
    badge: "",
    src: V + "2801-360.mp4",
    desc: "Complete projectile motion class - horizontal and inclined projection, range and maximum height, plus the tricky MCQ shortcuts that save you time in the paper.",
    points: [
      "Horizontal, angular and inclined-plane projection",
      "Range, time of flight and maximum height derivations",
      "12 MCQ shortcuts for the theory paper",
      "Structured essay question fully worked out"
    ]
  },
  {
    id: "ch-01",
    title: "Organic Chemistry - Alkenes",
    cat: "chemistry",
    teacher: "Ruwan Jayasinghe Sir",
    free: false,
    duration: "1:04:05",
    lesson: "Theory Class 11",
    badge: "Popular",
    src: V + "50406-360.mp4",
    desc: "Every alkene reaction in the syllabus in one class - preparation, addition reactions, Markovnikov rule and the reaction map you need to memorise before the paper.",
    points: [
      "Full alkene reaction map on one page",
      "Markovnikov and anti-Markovnikov addition",
      "Mechanism drawing, step by step",
      "Common mistakes marked in past answer scripts"
    ]
  },
  {
    id: "bi-01",
    title: "Genetics - Mendel Laws",
    cat: "biology",
    teacher: "Chamari Fernando Miss",
    free: false,
    duration: "49:31",
    lesson: "Theory Class 06",
    badge: "",
    src: V + "44119-360.mp4",
    desc: "Monohybrid and dihybrid crosses explained from zero, with the Punnett square method that keeps your working clean and easy for the marker to follow.",
    points: [
      "Monohybrid and dihybrid crosses from zero",
      "Punnett square shortcut method",
      "Test cross and back cross problems",
      "2023 and 2024 essay questions discussed"
    ]
  },
  {
    id: "cm-02",
    title: "Revision Paper 12 - Full Discussion",
    cat: "combined-maths",
    teacher: "Nuwan Perera Sir",
    free: false,
    duration: "2:03:18",
    lesson: "Paper Class 12",
    badge: "Paper Class",
    src: V + "wm-preview-1.mp4",
    desc: "The complete discussion of Revision Paper 12. Every MCQ, every structured question and both essay questions, with marking scheme notes so you know exactly where the marks fall.",
    points: [
      "All 50 MCQs answered with reasoning",
      "Structured questions with the marking scheme",
      "Both essay questions worked on the board",
      "Paper PDF included with the class"
    ]
  },
  {
    id: "ic-01",
    title: "Database Normalization (1NF - 3NF)",
    cat: "ict",
    teacher: "Sahan Bandara Sir",
    free: false,
    duration: "55:47",
    lesson: "Theory Class 08",
    badge: "New",
    src: V + "6102-360.mp4",
    desc: "Normalization made simple. We take one messy table and walk it through 1NF, 2NF and 3NF together, exactly like the question that comes every year in the ICT paper.",
    points: [
      "1NF, 2NF and 3NF on a single worked table",
      "Partial and transitive dependency spotted quickly",
      "ER diagram to table conversion",
      "Past paper normalization question solved"
    ]
  },
  {
    id: "ac-01",
    title: "Manufacturing Accounts",
    cat: "accounting",
    teacher: "Dilan Weerasooriya Sir",
    free: false,
    duration: "1:18:22",
    lesson: "Theory Class 07",
    badge: "",
    src: V + "50415-360.mp4",
    desc: "Prime cost, factory cost and cost of goods manufactured built up line by line, then a full past paper account prepared from raw trial balance figures.",
    points: [
      "Prime cost to cost of production, line by line",
      "Work in progress adjustments",
      "Full account prepared from a trial balance",
      "Answer layout that gets full presentation marks"
    ]
  },
  {
    id: "ph-02",
    title: "Electromagnetism - Introduction",
    cat: "physics",
    teacher: "Kasun Silva Sir",
    free: true,
    duration: "32:10",
    lesson: "Free Sample Class",
    badge: "Free",
    src: V + "50415-360.mp4",
    desc: "A free sample class so you can see how the lessons are taught before you pay for anything. Magnetic fields, flux and the right hand rule, taught at full class pace.",
    points: [
      "Magnetic field and flux from the beginning",
      "Right hand rule with three board examples",
      "No payment needed - watch the full class free",
      "Same teaching style as every paid class"
    ]
  },
  {
    id: "ch-02",
    title: "Mole Concept - Quick Revision",
    cat: "chemistry",
    teacher: "Ruwan Jayasinghe Sir",
    free: true,
    duration: "26:44",
    lesson: "Free Revision",
    badge: "Free",
    src: V + "preview-h264.mp4",
    desc: "Free 26 minute revision on the mole concept - moles, molar mass, limiting reagent and percentage yield, all in one sitting before your next paper.",
    points: [
      "Mole, molar mass and Avogadro number recap",
      "Limiting reagent problems solved fast",
      "Percentage yield and purity sums",
      "Free for every registered student"
    ]
  },
  {
    id: "bi-02",
    title: "Human Digestive System",
    cat: "biology",
    teacher: "Chamari Fernando Miss",
    free: false,
    duration: "1:02:19",
    lesson: "Theory Class 14",
    badge: "",
    src: V + "wm-preview-2.mp4",
    desc: "The whole digestive system with labelled diagrams drawn live on the board, plus the enzyme table you should memorise for the structured essay question.",
    points: [
      "Labelled diagrams drawn live",
      "Complete enzyme and secretion table",
      "Absorption and assimilation explained simply",
      "Structured essay question practice"
    ]
  },
  {
    id: "ic-02",
    title: "Python Loops & Functions",
    cat: "ict",
    teacher: "Sahan Bandara Sir",
    free: false,
    duration: "1:09:03",
    lesson: "Theory Class 12",
    badge: "Popular",
    src: V + "50406-360.mp4",
    desc: "Loops, nested loops and user defined functions coded live from an empty editor, with the pseudocode to Python conversion that the paper always asks for.",
    points: [
      "for and while loops coded live",
      "Nested loops with pattern printing questions",
      "User defined functions and parameters",
      "Pseudocode to Python conversion practice"
    ]
  },
  {
    id: "ac-02",
    title: "Bank Reconciliation Statement",
    cat: "accounting",
    teacher: "Dilan Weerasooriya Sir",
    free: false,
    duration: "47:55",
    lesson: "Theory Class 05",
    badge: "",
    src: V + "50422-360.mp4",
    desc: "Adjusted cash book and the reconciliation statement prepared together, with every unpresented cheque and direct debit handled the way the marking scheme wants.",
    points: [
      "Adjusted cash book prepared first",
      "Unpresented and uncredited cheques",
      "Bank errors and standing orders",
      "Complete past paper question worked out"
    ]
  },
  {
    id: "cm-03",
    title: "Integration by Parts",
    cat: "combined-maths",
    teacher: "Nuwan Perera Sir",
    free: false,
    duration: "1:06:12",
    lesson: "Theory Class 18",
    badge: "",
    src: V + "6102-360.mp4",
    desc: "The LIATE order, repeated integration by parts and the circular case that most students get stuck on, with ten paper-level sums solved on the board.",
    points: [
      "LIATE selection rule explained",
      "Repeated and circular integration by parts",
      "Definite integral applications",
      "Ten paper-level sums worked out"
    ]
  },
  {
    id: "ph-03",
    title: "Thermodynamics - Gas Laws",
    cat: "physics",
    teacher: "Kasun Silva Sir",
    free: false,
    duration: "1:14:38",
    lesson: "Theory Class 16",
    badge: "",
    src: V + "44119-360.mp4",
    desc: "Ideal gas equation, isothermal and adiabatic processes, and the first law of thermodynamics applied to every process type asked in the A/L paper.",
    points: [
      "Ideal gas equation and kinetic theory",
      "Isothermal, adiabatic and isobaric processes",
      "First law applied to each process",
      "P-V graph questions from past papers"
    ]
  }
];
