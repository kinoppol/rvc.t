/** @type {import('tailwindcss').Config} */
module.exports = {
	content: [
		"./*",
		"./pages/**/*.{html,php}",
		"./pages/admin/*.{html,php}",
		"./pages/study/*.{html,php}",
		"./pages/test/*.{html,php}",
		"./pages/user/*.{html,php}",
	],
	theme: {
		extend: {},
	},
	plugins: [],
};
