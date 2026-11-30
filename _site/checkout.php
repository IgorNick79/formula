<!doctype html>

<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>Формула Букета</title>

	<meta name="description" content="" />
	<meta property="og:type" content="website"/>

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="css/global.css">
	<link rel="stylesheet" href="css/adaptives.css" media="screen and (min-width: 1000px) and (max-width: 1840px)">
	<link rel="stylesheet" href="css/mobile.css" media="screen and (max-width: 999px)">
	
	<meta name="viewport" content="width=device-width,initial-scale=1.0">
</head>
 
<body class="page-checkout">

<!--noindex-->
	<svg xmlns="http://www.w3.org/2000/svg" style="display:none;">
		<symbol id="icon-search" viewBox="0 0 24 24" fill="none">
			<path d="M21.0078 21L17.0078 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
			<rect x="2.75" y="2.75" width="16.5" height="16.5" rx="8.25" stroke="currentColor" stroke-width="1.5"/>
		</symbol>
		<symbol id="icon-user" viewBox="0 0 24 24" fill="none">
			<rect x="2.75" y="2.75" width="18.5" height="18.5" rx="9.25" stroke="currentColor" stroke-width="1.5"/>
			<path d="M8.95557 10C8.95557 11.6568 10.2987 13 11.9556 13C13.6124 13 14.9556 11.6568 14.9556 10C14.9556 8.34314 13.6124 7 11.9556 7C10.2987 7 8.95557 8.34314 8.95557 10Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
			<path d="M17.9556 19C17.9556 17.3432 15.2693 16 11.9556 16C8.64186 16 5.95557 17.3432 5.95557 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-heart" viewBox="0 0 24 24">
			<path d="M20.4879 5.50292C20.0116 5.02645 19.4462 4.64848 18.8238 4.39061C18.2015 4.13273 17.5344 4 16.8607 4C16.187 4 15.52 4.13273 14.8976 4.39061C14.2752 4.64848 13.7098 5.02645 13.2335 5.50292L12.2452 6.4913L11.2568 5.50292C10.2948 4.54094 8.99005 4.0005 7.6296 4.0005C6.26914 4.0005 4.96441 4.54094 4.00242 5.50292C3.04044 6.46491 2.5 7.76964 2.5 9.1301C2.5 10.4906 3.04044 11.7953 4.00242 12.7573L4.99081 13.7457L12.2452 21L19.4995 13.7457L20.4879 12.7573C20.9644 12.281 21.3423 11.7156 21.6002 11.0932C21.8581 10.4708 21.9908 9.80377 21.9908 9.1301C21.9908 8.45642 21.8581 7.78935 21.6002 7.16699C21.3423 6.54463 20.9644 5.97917 20.4879 5.50292V5.50292Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-cart" viewBox="0 0 24 24" fill="none">
			<path d="M21 6V20C21 20.5304 20.7893 21.0391 20.4142 21.4142C20.0391 21.7893 19.5304 22 19 22H5C4.46957 22 3.96086 21.7893 3.58579 21.4142C3.21071 21.0391 3 20.5304 3 20V6L6 2H18L21 6ZM3 6H21M16 10C16 11.0609 15.5786 12.0783 14.8284 12.8284C14.0783 13.5786 13.0609 14 12 14C10.9391 14 9.92172 13.5786 9.17158 12.8284C8.42143 12.0783 8 11.0609 8 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-arr" viewBox="0 0 32 32" fill="none">
			<path d="M18.75 8.5L11.25 16L18.75 23.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-flower" viewBox="0 0 24 24" fill="none">
			<path d="M12.517 10.3667L11.6003 7.93333C11.4871 7.64444 11.4306 7.34444 11.4306 7.03333C11.4306 6.34444 11.7927 6 12.517 6C13.2186 6 13.5694 6.33333 13.5694 7C13.5694 7.36667 13.5129 7.67778 13.3997 7.93333L12.517 10.3667ZM11.0571 11.1333L8.4429 10.6667C8.11471 10.6111 7.79218 10.4833 7.47531 10.2833C7.15844 10.0833 7 9.83889 7 9.55C7 9.38333 7.04527 9.21111 7.1358 9.03333C7.22634 8.84444 7.35082 8.68889 7.50926 8.56667C7.6677 8.43333 7.83745 8.36667 8.01852 8.36667C8.44856 8.36667 8.89558 8.63333 9.35957 9.16667L11.0571 11.1333ZM13.9769 11.1333L15.6744 9.16667C15.8668 8.94444 16.0818 8.75556 16.3194 8.6C16.5684 8.44444 16.7948 8.36667 16.9985 8.36667C17.1795 8.36667 17.3436 8.43333 17.4907 8.56667C17.6492 8.68889 17.7737 8.84444 17.8642 9.03333C17.9547 9.21111 18 9.38333 18 9.55C18 9.73889 17.9264 9.91667 17.7793 10.0833C17.6322 10.2389 17.4455 10.3667 17.2191 10.4667C17.0041 10.5667 16.7834 10.6333 16.5571 10.6667L13.9769 11.1333ZM12.517 13.2333C12.1662 13.2333 11.8663 13.1167 11.6173 12.8833C11.3796 12.65 11.2608 12.3556 11.2608 12C11.2608 11.6556 11.3796 11.3667 11.6173 11.1333C11.8663 10.8889 12.1662 10.7667 12.517 10.7667C12.8678 10.7667 13.162 10.8889 13.3997 11.1333C13.6487 11.3667 13.7731 11.6556 13.7731 12C13.7731 12.3444 13.6487 12.6389 13.3997 12.8833C13.162 13.1167 12.8678 13.2333 12.517 13.2333ZM8.00154 15.6333C7.80916 15.6333 7.63374 15.5722 7.47531 15.45C7.32819 15.3167 7.20936 15.1556 7.11883 14.9667C7.03961 14.7778 7 14.6056 7 14.45C7 14.1611 7.15844 13.9167 7.47531 13.7167C7.79218 13.5167 8.11471 13.3889 8.4429 13.3333L11.0571 12.8667L9.35957 14.8333C8.90689 15.3667 8.45422 15.6333 8.00154 15.6333ZM16.9815 15.6333C16.7778 15.6333 16.5571 15.5556 16.3194 15.4C16.0818 15.2333 15.8668 15.0444 15.6744 14.8333L13.9769 12.8667L16.5571 13.3333C16.8853 13.3889 17.2078 13.5167 17.5247 13.7167C17.8416 13.9167 18 14.1611 18 14.45C18 14.7056 17.9038 14.9667 17.7114 15.2333C17.5303 15.5 17.287 15.6333 16.9815 15.6333ZM12.517 18C11.7927 18 11.4306 17.6222 11.4306 16.8667C11.4306 16.7333 11.4475 16.6 11.4815 16.4667C11.5154 16.3333 11.555 16.2 11.6003 16.0667L12.517 13.6333L13.3997 16.0667C13.4563 16.2111 13.4959 16.3611 13.5185 16.5167C13.5525 16.6611 13.5694 16.8111 13.5694 16.9667C13.5694 17.6556 13.2186 18 12.517 18Z" fill="currentColor"/>
		</symbol>
		<symbol id="icon-close" viewBox="0 0 24 24" fill="none">
			<path d="M17.1903 6.11224C17.4832 5.81941 17.958 5.81938 18.2509 6.11224C18.5436 6.40513 18.5437 6.87994 18.2509 7.17279L13.2421 12.1806L18.2509 17.1894C18.5435 17.4821 18.5433 17.957 18.2509 18.2499C17.958 18.5428 17.4823 18.5428 17.1894 18.2499L12.1806 13.2411L7.17276 18.2499C6.87987 18.5428 6.4051 18.5428 6.11222 18.2499C5.81969 17.957 5.81947 17.4822 6.11222 17.1894L11.12 12.1806L6.11222 7.17279C5.81934 6.87992 5.81939 6.40514 6.11222 6.11224C6.40511 5.81936 6.87987 5.81935 7.17276 6.11224L12.1816 11.1201L17.1903 6.11224Z" fill="currentColor"/>
		</symbol>
		<symbol id="arr-down" viewBox="0 0 16 16" fill="none">
			<path d="M13 6L8 11L3 6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>

		<symbol id="icon-plus" viewBox="0 0 24 24" fill="none">
			<path d="M11.9951 5.25488C12.4092 5.25495 12.7451 5.59077 12.7451 6.00488V11.25H18C18.4142 11.25 18.75 11.5858 18.75 12C18.75 12.4142 18.4142 12.75 18 12.75H12.7451V18.0049C12.7451 18.4191 12.4093 18.7548 11.9951 18.7549C11.5809 18.7549 11.2451 18.4191 11.2451 18.0049V12.75H6C5.58579 12.75 5.25 12.4142 5.25 12C5.25 11.5858 5.58579 11.25 6 11.25H11.2451V6.00488C11.2452 5.59072 11.5809 5.25488 11.9951 5.25488Z" fill="#282828"/>
		</symbol>

		<symbol id="view-grid" viewBox="0 0 24 24" fill="none">
			<rect x="2.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
		</symbol>
		<symbol id="view-default" viewBox="0 0 24 24" fill="none">
			<path d="M3 4C3 4.55228 3.44772 5 4 5C4.55228 5 5 4.55228 5 4C5 3.44772 4.55228 3 4 3C3.44772 3 3 3.44772 3 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 4C11 4.55228 11.4477 5 12 5C12.5523 5 13 4.55228 13 4C13 3.44772 12.5523 3 12 3C11.4477 3 11 3.44772 11 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 4C19 4.55228 19.4477 5 20 5C20.5523 5 21 4.55228 21 4C21 3.44772 20.5523 3 20 3C19.4477 3 19 3.44772 19 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M3 12C3 12.5523 3.44772 13 4 13C4.55228 13 5 12.5523 5 12C5 11.4477 4.55228 11 4 11C3.44772 11 3 11.4477 3 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 12C11 12.5523 11.4477 13 12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 12C19 12.5523 19.4477 13 20 13C20.5523 13 21 12.5523 21 12C21 11.4477 20.5523 11 20 11C19.4477 11 19 11.4477 19 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M3 20C3 20.5523 3.44772 21 4 21C4.55228 21 5 20.5523 5 20C5 19.4477 4.55228 19 4 19C3.44772 19 3 19.4477 3 20Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 20C11 20.5523 11.4477 21 12 21C12.5523 21 13 20.5523 13 20C13 19.4477 12.5523 19 12 19C11.4477 19 11 19.4477 11 20Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 20C19 20.5523 19.4477 21 20 21C20.5523 21 21 20.5523 21 20C21 19.4477 20.5523 19 20 19C19.4477 19 19 19.4477 19 20Z" stroke="currentColor" stroke-width="2"/>
		</symbol>
	</svg>
<!--/noindex-->

<main class="content">
	<section class="header">
		<div class="wrap">
			<a href="/" class="logo">
				<svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/logo.svg#logo"></use></svg>
				<svg class="compact"><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/logo.svg#logo-compact"></use></svg>
			</a>
			<div class="delivery flex">
				<div class="item flex">
					<svg width="64" height="64" viewBox="0 0 64 64" fill="none">
						<rect x="0.444444" y="0.444444" width="63.1111" height="63.1111" stroke="#C2C2C2" stroke-width="0.888889"/>
						<path d="M31.9276 12.4444C32.211 12.4602 32.8049 13.0264 33.061 13.2179C37.0432 16.1951 42.1598 17.411 46.9595 18.3884C47.4279 18.4838 48.4571 18.487 48.8061 18.7254C48.9265 19.0456 48.8815 19.5353 48.8765 19.8793C48.8296 23.1321 48.8815 26.3901 48.838 29.6426C48.8131 31.4924 48.6851 33.3319 48.2257 35.1296C46.5456 41.7041 41.4326 46.6199 35.8461 50.1614C34.628 50.9352 33.4024 51.6658 32.1663 52.4233C32.1495 52.4268 32.0372 52.4511 32.0211 52.4427C24.3852 48.3901 16.4899 41.8456 15.3618 32.7635C15.074 30.4463 15.147 27.6641 15.1424 25.3158L15.1326 20.96C15.1302 20.2995 15.0841 19.3297 15.1346 18.7015C15.7616 18.6379 17.1536 18.3332 17.8215 18.2111C22.6024 17.3374 28.2078 15.6812 31.9276 12.4444ZM31.9787 51.5635C38.7471 47.5756 45.3774 42.7909 47.4424 34.7838C48.1467 32.054 48.0433 29.768 48.0658 26.99C48.0862 24.4528 48.0108 21.8191 48.0772 19.2954C46.2962 19.1134 44.4442 18.6936 42.7251 18.2567C39.4487 17.4239 36.1546 16.3151 33.3385 14.4197C33.117 14.2707 32.1416 13.4697 31.9983 13.4387C27.3967 17.0956 21.6407 18.3424 16.002 19.3373C15.9924 19.3949 15.9829 19.4527 15.9733 19.5103C15.9528 20.0945 15.9643 20.7204 15.9652 21.3035L15.9695 25.2312C15.9684 27.7634 15.8826 30.6608 16.2478 33.1539C17.2472 39.9781 22.7016 45.6305 28.3221 49.2504L30.7726 50.8061C31.0259 50.9645 31.7838 51.4115 31.9787 51.5635Z" fill="#C2C2C2"/>
						<path d="M43.017 23.681C43.1575 23.7428 43.1064 23.6941 43.1732 23.8342C43.096 24.1762 40.9698 26.0745 40.6097 26.4255C38.4807 28.5005 36.3756 30.61 34.4466 32.8729C33.5903 33.8706 32.7473 34.8796 31.9179 35.8995C31.5005 36.4148 30.8696 37.2776 30.4301 37.7221C28.7186 35.8352 27.2327 33.8793 25.3706 32.0631C25.0915 31.7577 24.3474 31.1573 24.4362 30.7781L24.5502 30.7444C25.3915 30.9204 28.256 33.3981 28.9808 34.0935C29.4582 34.5569 29.9145 35.0413 30.3482 35.5453C30.7196 34.8603 31.8455 33.6896 32.3964 33.0975C34.583 30.7137 36.919 28.4696 39.3904 26.3785C40.3753 25.5317 41.8741 24.2518 43.017 23.681Z" fill="#C2C2C2"/>
						<path d="M46.7101 30.8189C46.7296 29.3764 46.7306 27.9336 46.7121 26.4911C46.7091 26.0868 46.6246 24.8844 46.7836 24.612L46.8621 24.6058C47.1525 24.9125 47.2305 31.0789 46.973 31.4679C46.6166 38.8648 41.162 44.5863 35.2171 48.3762C34.2709 48.9792 33.2521 49.5385 32.3261 50.1589C31.7151 50.4137 30.8492 49.6627 30.3094 49.3269C27.4998 47.578 24.5793 45.4919 22.3737 43.017C22.2449 42.9236 21.642 42.2037 21.5164 42.0541C20.026 40.2802 18.4854 37.8729 17.8973 35.6183C18.1386 35.6967 18.0754 35.8564 18.3593 36.0633C18.6088 36.5944 18.7891 37.1096 19.0344 37.6335C19.6152 38.8441 20.3211 39.9915 21.1406 41.0571C21.5118 41.5372 21.8837 41.9769 22.2783 42.4353C22.4826 42.6725 22.8949 43.0762 23.0572 43.2948C25.3287 45.6271 28.1463 47.6371 30.9247 49.3234C31.2007 49.4913 31.7892 49.9731 32.068 49.9577C32.1243 49.8936 32.625 49.5618 32.7326 49.4993C38.5487 46.1257 44.3824 41.3918 46.1348 34.631C46.4632 33.3651 46.5591 32.1117 46.7101 30.8189Z" fill="#C2C2C2"/>
						<path d="M32.0448 15.0336C32.9214 15.565 33.7786 16.0981 34.7023 16.5457C34.9185 16.6505 35.1984 16.7684 35.3857 16.9057L35.3773 16.9716C35.4986 17.0294 35.6206 17.0854 35.7435 17.1397L35.7205 17.2327C35.5341 17.2586 35.4925 17.0534 35.3777 17.2006C34.5373 16.8987 32.7547 15.8827 32.0326 15.3617C31.1625 16.1355 28.2947 17.4641 27.1669 17.9214C24.287 19.0388 22.1362 19.5853 19.1052 20.1806C18.4289 20.3647 18.0059 20.341 17.3424 20.4384C17.4412 24.5092 17.1169 28.5689 17.5693 32.6137C17.6575 33.4022 17.867 34.2241 18.0564 34.9939C18.1235 35.2856 18.3284 35.8149 18.3593 36.0633C18.0754 35.8564 18.1386 35.6967 17.8973 35.6183C17.741 35.2522 17.5699 34.4757 17.4853 34.0806C16.8733 31.2203 16.9298 28.5218 16.9719 25.6349C17.0023 23.839 17.0225 22.0429 17.0323 20.2468C17.7462 20.0734 18.4592 19.972 19.181 19.8207C19.9298 19.7225 20.6292 19.5071 21.3603 19.3668C23.332 18.9886 25.039 18.332 26.9139 17.6609C27.9794 17.2856 29.4107 16.5134 30.4337 15.981C30.9589 15.7076 31.4589 15.3168 32.0448 15.0336Z" fill="#C2C2C2"/>
						<path d="M35.3857 16.9057C36.4674 17.2967 37.513 17.8594 38.6451 18.1898C38.9825 18.2883 40.2606 18.6877 40.4952 18.8457L40.524 18.9208C40.1518 19.2099 35.9332 17.5324 35.3777 17.2006C35.4925 17.0534 35.5341 17.2586 35.7205 17.2327L35.7435 17.1397C35.6206 17.0854 35.4986 17.0294 35.3773 16.9716L35.3857 16.9057Z" fill="#C2C2C2"/>
					</svg>
					<div class="text">
						<div class="heading s">Бережная доставка от 60 минут</div>
						<p class="body xs">Привезём букет по Санкт-Петербургу за час или <br>к точному времени — без опозданий и лишних звонков</p>
					</div>
				</div>
				<div class="item flex">
					<svg width="64" height="64" viewBox="0 0 64 64" fill="none">
						<rect x="0.444444" y="0.444444" width="63.1111" height="63.1111" stroke="#C2C2C2" stroke-width="0.888889"/>
						<path d="M31.9276 12.4444C32.211 12.4602 32.8049 13.0264 33.061 13.2179C37.0432 16.1951 42.1598 17.411 46.9595 18.3884C47.4279 18.4838 48.4571 18.487 48.8061 18.7254C48.9265 19.0456 48.8815 19.5353 48.8765 19.8793C48.8296 23.1321 48.8815 26.3901 48.838 29.6426C48.8131 31.4924 48.6851 33.3319 48.2257 35.1296C46.5456 41.7041 41.4326 46.6199 35.8461 50.1614C34.628 50.9352 33.4024 51.6658 32.1663 52.4233C32.1495 52.4268 32.0372 52.4511 32.0211 52.4427C24.3852 48.3901 16.4899 41.8456 15.3618 32.7635C15.074 30.4463 15.147 27.6641 15.1424 25.3158L15.1326 20.96C15.1302 20.2995 15.0841 19.3297 15.1346 18.7015C15.7616 18.6379 17.1536 18.3332 17.8215 18.2111C22.6024 17.3374 28.2078 15.6812 31.9276 12.4444ZM31.9787 51.5635C38.7471 47.5756 45.3774 42.7909 47.4424 34.7838C48.1467 32.054 48.0433 29.768 48.0658 26.99C48.0862 24.4528 48.0108 21.8191 48.0772 19.2954C46.2962 19.1134 44.4442 18.6936 42.7251 18.2567C39.4487 17.4239 36.1546 16.3151 33.3385 14.4197C33.117 14.2707 32.1416 13.4697 31.9983 13.4387C27.3967 17.0956 21.6407 18.3424 16.002 19.3373C15.9924 19.3949 15.9829 19.4527 15.9733 19.5103C15.9528 20.0945 15.9643 20.7204 15.9652 21.3035L15.9695 25.2312C15.9684 27.7634 15.8826 30.6608 16.2478 33.1539C17.2472 39.9781 22.7016 45.6305 28.3221 49.2504L30.7726 50.8061C31.0259 50.9645 31.7838 51.4115 31.9787 51.5635Z" fill="#C2C2C2"/>
						<path d="M43.017 23.681C43.1575 23.7428 43.1064 23.6941 43.1732 23.8342C43.096 24.1762 40.9698 26.0745 40.6097 26.4255C38.4807 28.5005 36.3756 30.61 34.4466 32.8729C33.5903 33.8706 32.7473 34.8796 31.9179 35.8995C31.5005 36.4148 30.8696 37.2776 30.4301 37.7221C28.7186 35.8352 27.2327 33.8793 25.3706 32.0631C25.0915 31.7577 24.3474 31.1573 24.4362 30.7781L24.5502 30.7444C25.3915 30.9204 28.256 33.3981 28.9808 34.0935C29.4582 34.5569 29.9145 35.0413 30.3482 35.5453C30.7196 34.8603 31.8455 33.6896 32.3964 33.0975C34.583 30.7137 36.919 28.4696 39.3904 26.3785C40.3753 25.5317 41.8741 24.2518 43.017 23.681Z" fill="#C2C2C2"/>
						<path d="M46.7101 30.8189C46.7296 29.3764 46.7306 27.9336 46.7121 26.4911C46.7091 26.0868 46.6246 24.8844 46.7836 24.612L46.8621 24.6058C47.1525 24.9125 47.2305 31.0789 46.973 31.4679C46.6166 38.8648 41.162 44.5863 35.2171 48.3762C34.2709 48.9792 33.2521 49.5385 32.3261 50.1589C31.7151 50.4137 30.8492 49.6627 30.3094 49.3269C27.4998 47.578 24.5793 45.4919 22.3737 43.017C22.2449 42.9236 21.642 42.2037 21.5164 42.0541C20.026 40.2802 18.4854 37.8729 17.8973 35.6183C18.1386 35.6967 18.0754 35.8564 18.3593 36.0633C18.6088 36.5944 18.7891 37.1096 19.0344 37.6335C19.6152 38.8441 20.3211 39.9915 21.1406 41.0571C21.5118 41.5372 21.8837 41.9769 22.2783 42.4353C22.4826 42.6725 22.8949 43.0762 23.0572 43.2948C25.3287 45.6271 28.1463 47.6371 30.9247 49.3234C31.2007 49.4913 31.7892 49.9731 32.068 49.9577C32.1243 49.8936 32.625 49.5618 32.7326 49.4993C38.5487 46.1257 44.3824 41.3918 46.1348 34.631C46.4632 33.3651 46.5591 32.1117 46.7101 30.8189Z" fill="#C2C2C2"/>
						<path d="M32.0448 15.0336C32.9214 15.565 33.7786 16.0981 34.7023 16.5457C34.9185 16.6505 35.1984 16.7684 35.3857 16.9057L35.3773 16.9716C35.4986 17.0294 35.6206 17.0854 35.7435 17.1397L35.7205 17.2327C35.5341 17.2586 35.4925 17.0534 35.3777 17.2006C34.5373 16.8987 32.7547 15.8827 32.0326 15.3617C31.1625 16.1355 28.2947 17.4641 27.1669 17.9214C24.287 19.0388 22.1362 19.5853 19.1052 20.1806C18.4289 20.3647 18.0059 20.341 17.3424 20.4384C17.4412 24.5092 17.1169 28.5689 17.5693 32.6137C17.6575 33.4022 17.867 34.2241 18.0564 34.9939C18.1235 35.2856 18.3284 35.8149 18.3593 36.0633C18.0754 35.8564 18.1386 35.6967 17.8973 35.6183C17.741 35.2522 17.5699 34.4757 17.4853 34.0806C16.8733 31.2203 16.9298 28.5218 16.9719 25.6349C17.0023 23.839 17.0225 22.0429 17.0323 20.2468C17.7462 20.0734 18.4592 19.972 19.181 19.8207C19.9298 19.7225 20.6292 19.5071 21.3603 19.3668C23.332 18.9886 25.039 18.332 26.9139 17.6609C27.9794 17.2856 29.4107 16.5134 30.4337 15.981C30.9589 15.7076 31.4589 15.3168 32.0448 15.0336Z" fill="#C2C2C2"/>
						<path d="M35.3857 16.9057C36.4674 17.2967 37.513 17.8594 38.6451 18.1898C38.9825 18.2883 40.2606 18.6877 40.4952 18.8457L40.524 18.9208C40.1518 19.2099 35.9332 17.5324 35.3777 17.2006C35.4925 17.0534 35.5341 17.2586 35.7205 17.2327L35.7435 17.1397C35.6206 17.0854 35.4986 17.0294 35.3773 16.9716L35.3857 16.9057Z" fill="#C2C2C2"/>
					</svg>
					<div class="text">
						<div class="heading s">Гарантия свежести и защита</div>
						<p class="body xs">Отбираем свежие цветы и заботливо <br>укрываем букет от перепадов температуры и осадков</p>
					</div>
				</div>
			</div>
		</div>
	</section>

	<section class="section-head indent-s">
		<div class="wrap">
			<div class="container">
				<div class="back flex">
					<svg class="icon s" viewBox="0 0 16 16" fill="none">
						<path d="M10 13L5 8L10 3" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
					</svg>
					<a href="#" class="ui m beige">вернуться в корзину</a>
				</div>
				<h1 class="display page">Оформление заказа</h1>
			</div>
		</div>
	</section>

	<section class="section-checkout">
		<div class="wrap">
			<div class="container grid-gap form">

				<div class="checkout__main">
					<div class="checkout__section">
						<div class="checkout__label">
							<div class="heading l block-sticky">Адрес</div>
						</div>
						<div class="checkout__content">
							<div class="block-item">
								<div class="heading s">Способ доставки</div>
								<div class="radio-item first flex space-between">
									<label class="radio">
										<input type="radio" name="delivery" value="1"><span class="box"></span>
										<p class="body s">курьер</p>
									</label>
								</div>
								<div class="radio-item last flex space-between">
									<label class="radio">
										<input type="radio" name="delivery" value="2"><span class="box"></span>
										<p class="body s">самовывоз</p>
									</label>
								</div>
							</div>
							<div class="block-item">
								<div class="heading s">Дата и время доставки</div>
								<div class="date-interval scrollable">
									<ul>
										<li class="active">
											<div class="editorial l">21</div>
											<div class="label beige">чт</div>
										</li>
										<li class="">
											<div class="editorial l">22</div>
											<div class="label beige">пт</div>
										</li>
										<li class="">
											<div class="editorial l">21</div>
											<div class="label beige">ЧТ</div>
										</li>
										<li class="item">
											<div class="editorial l">21</div>
											<div class="label beige">ЧТ</div>
										</li>
										<li class="item">
											<div class="editorial l">21</div>
											<div class="label beige">ЧТ</div>
										</li>
									</ul>
									<div class="scroll-arr">
										<svg class="icon pointer" viewBox="0 0 24 24" fill="none">
											<path d="M8.21973 3.29102C7.92688 2.99812 7.92685 2.52237 8.21973 2.22949C8.5126 1.93705 8.9875 1.93689 9.28027 2.22949L18.5254 11.4746L18.5762 11.5312C18.8008 11.8063 18.8006 12.2034 18.5762 12.4785L18.5254 12.5352L9.28027 21.7803C8.98743 22.0731 8.51263 22.073 8.21973 21.7803C7.92683 21.4874 7.92683 21.0126 8.21973 20.7197L16.9336 12.0059L8.21973 3.29102Z" fill="#282828"/>
										</svg>
									</div>
								</div>
								<div class="radio-item first">
									<div class="flex space-between">
										<label class="radio">
											<input type="radio" name="date" value="2"><span class="box"></span>
											<p class="body s">выбрать интервал</p>
										</label>
										<div class="body s">790 ₽</div>
									</div>
									<div class="time-interval scrollable">
										<ul class="tags">
											<li class="active"><span>09:00 - 12:00</span></li>
											<li class=""><span>10:00 - 13:00</span></li>
											<li class=""><span>11:00 - 14:00</span></li>
											<li class="item"><span>12:00 - 15:00</span></li>
											<li class="item"><span>13:00 - 16:00</span></li>
											<li class="item"><span>14:00 - 16:00</span></li>
											<li class="item"><span>15:00 - 17:00</span></li>
											<li class="item"><span>16:00 - 18:00</span></li>
											<li class="item"><span>17:00 - 19:00</span></li>
											<li class="item"><span>18:00 - 20:00</span></li>
											<li class="item"><span>19:00 - 21:00</span></li>
										</ul>
										<div class="scroll-arr">
											<svg class="icon pointer" viewBox="0 0 24 24" fill="none">
												<path d="M8.21973 3.29102C7.92688 2.99812 7.92685 2.52237 8.21973 2.22949C8.5126 1.93705 8.9875 1.93689 9.28027 2.22949L18.5254 11.4746L18.5762 11.5312C18.8008 11.8063 18.8006 12.2034 18.5762 12.4785L18.5254 12.5352L9.28027 21.7803C8.98743 22.0731 8.51263 22.073 8.21973 21.7803C7.92683 21.4874 7.92683 21.0126 8.21973 20.7197L16.9336 12.0059L8.21973 3.29102Z" fill="#282828"/>
											</svg>
										</div>
									</div>
								</div>
								<div class="radio-item flex space-between">
									<label class="radio">
										<input type="radio" name="date" value="21"><span class="box"></span>
										<p class="body s">в течении 60 минут</p>
									</label>
									<div class="body s">2 500 ₽</div>
								</div>
								<div class="radio-item last flex space-between">
									<label class="radio">
										<input type="radio" name="date" value="21"><span class="box"></span>
										<p class="body s">точное время</p>
									</label>
									<div class="body s">1 200 ₽</div>
								</div>
							</div>
							<div class="block-item">
								<div class="heading s">Адрес доставки</div>
								<div class="inputbox"><input type="text" name="address" value="" class="input req body m" placeholder="Улица и дом" autocomplete="off"></div>
								<div class="columns">
									<div class="inputbox"><input type="text" name="address" value="" class="input req body m" placeholder="Кв./офис" autocomplete="off"></div>
									<div class="inputbox"><input type="text" name="address" value="" class="input body m" placeholder="Домофон" autocomplete="off"></div>
									<div class="inputbox"><input type="text" name="address" value="" class="input body m" placeholder="Подъезд" autocomplete="off"></div>
									<div class="inputbox"><input type="text" name="address" value="" class="input body m" placeholder="Этаж" autocomplete="off"></div>
								</div>
								<div class="inputbox"><input type="text" name="comment" value="" class="input body m" placeholder="Комментарий, например, предварительно позвоните по телефону" autocomplete="off"></div>
								<label class="checkbox">
				                    <input type="checkbox" name="add">
				                    <span class="box"></span>
				                    <p class="body s">Добавить в мои адреса</p>
				                </label>
							</div>
						</div>
					</div>

					<div class="checkout__section">
						<div class="checkout__label">
							<div class="heading l block-sticky">Получатель</div>
						</div>
						<div class="checkout__content">
							<div class="block-item">
								<div class="heading s">Контакты</div>
								<div class="inputbox"><input type="text" name="213" value="" class="input req body m" placeholder="Ваше имя" autocomplete="off"></div>
								<div class="inputbox"><input type="text" name="a123ddress" value="" class="input req body m" placeholder="Телефон" autocomplete="off"></div>
								<div class="inputbox"><input type="text" name="add1ress" value="" class="input body m" placeholder="Эл. почта" autocomplete="off"></div>
								<label class="checkbox">
				                    <input type="checkbox" name="add">
				                    <span class="box"></span>
				                    <p class="body s">Получает другой человек</p>
				                </label>
							</div>
							<div class="block-item">
								<div class="heading s">Открытка/пожелание</div>
								<div class="inputbox last"><input type="text" name="comment" value="" class="input body m" placeholder="Пожелание на открытке" autocomplete="off"></div>
							</div>
						</div>
					</div>

					<div class="checkout__section">
						<div class="checkout__label">
							<div class="heading l block-sticky">Способ оплаты</div>
						</div>
						<div class="checkout__content">
							<div class="block-item">
								<div class="heading s">Способ оплаты</div>
								<div class="radio-item first flex space-between">
									<label class="radio">
										<input type="radio" name="payment" value="1"><span class="box"></span>
										<p class="body s">СБП</p>
									</label>
									<ul class="payment">
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#sbp"></use></svg></a></li>
									</ul>
								</div>
								<div class="radio-item flex space-between">
									<label class="radio">
										<input type="radio" name="payment" value="2"><span class="box"></span>
										<p class="body s">картой</p>
									</label>
									<ul class="payment">
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#mir"></use></svg></a></li>
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#yookassa"></use></svg></a></li>
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#alpha"></use></svg></a></li>
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#sber"></use></svg></a></li>
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#yandex"></use></svg></a></li>
									</ul>
								</div>
								<div class="radio-item flex space-between">
									<label class="radio">
										<input type="radio" name="payment" value="1"><span class="box"></span>
										<p class="body s">наличными/картой в магазине</p>
									</label>
									<ul class="payment">
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#cash"></use></svg></a></li>
									</ul>
								</div>
								<div class="radio-item last flex space-between">
									<label class="radio">
										<input type="radio" name="payment" value="2"><span class="box"></span>
										<p class="body s">подарочной картой</p>
									</label>
									<ul class="payment">
										<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#gift"></use></svg></a></li>
									</ul>
								</div>
							</div>
						</div>
					</div>
				</div>
				<aside class="cart-panel">
					<div class="block-sticky">
						<div class="cart-items">
							<div class="item">
								<div class="im round-clip cover ar"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
								<div class="flex-grow">
									<div class="title flex">
										<div class="heading s">Букет «Белая сакура»</div>
										<div class="size white flex center">M</div>
									</div>
									<div class="label beige">Зефирная коллекция</div>
									<div class="action flex center space-between">
										<div class="quantity flex center">
											<svg class="icon s minus" viewBox="0 0 16 16" fill="none">
												<path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
											</svg>
											<input type="text" value="1" class="input body s" autocomplete="off">
											<svg class="icon s plus" viewBox="0 0 16 16" fill="none">
												<path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
											</svg>
										</div>
										<div class="flex body s">
											<span>21 135 ₽</span>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="block-total flex-column">
							<div class="item flex space-between">
								<div class="label strong">доставка</div>
								<div class="body s">0 ₽</div>
							</div>
							<div class="item flex space-between beige">
								<div class="label strong">персональная скидка 5%</div>
								<div class="body s">— 2 105 ₽</div>
							</div>
							<div class="item flex space-between total">
								<div class="label strong">Итого</div>
								<div class="flex center">
									<div class="body s muted">18 240 ₽</div>
									<div class="data price-s">51 195 ₽</div>
								</div>
							</div>
						</div>
						<label class="checkbox">
		                    <input type="checkbox" name="add">
		                    <span class="box"></span>
		                    <p class="body xs">Принимаю условия <a href="#" class="und">Публичной оферты</a></p>
		                </label>
		                <label class="checkbox">
		                    <input type="checkbox" name="add">
		                    <span class="box top"></span>
		                    <p class="body xs">Даю согласие на <a href="#" class="und">обработку персональных данных</a> в соответствии с Политикой конфиденциальности</p>
		                </label>
						<button class="button xl">Перейти к оплате</button>
						<ul class="payment">
							<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#mir"></use></svg></a></li>
							<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#yookassa"></use></svg></a></li>
							<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#alpha"></use></svg></a></li>
							<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#sber"></use></svg></a></li>
							<li><a href="#"><svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/common.svg#yandex"></use></svg></a></li>
						</ul>
					</div>
				</aside>

			</div>

		</div>
	</section>

</main>

<footer class="footer-info">
	<div class="wrap">
		<div class="container grid-gap">
			<div class="col-4">
				<div class="logo cover"><a href="./"><img src="/local/templates/aspro_next_custom/images/logo_foot.svg" alt=""></a></div>
			</div>
			<div class="col-3">
				<div class="heading s">Нужна помощь?</div>
				<p class="body s">Свяжитесь с нами и дайте нам знать, <br>чем мы можем вам помочь</p>
			</div>
			<div class="col-3">
				<div class="heading s">Позвони нам по телефону</div>
				<ul class="ui m">
					<li><a href="tel:">+7 (812) 317-08-00</a></li>
					<li><a href="#" class="link-slide underline"><span>Обратный звонок</span></a></li>
				</ul>
			</div>
			<div class="col-2">
				<div class="heading s">Напишите нам</div>
				<ul class="ui m">
					<li><a href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a></li>
					<li><a href="#" class="link-slide underline"><span>Задать вопрос</span></a></li>
				</ul>
			</div>
		</div>
		<div class="footline body legal">
			<div class="container">
				<div class="grid-gap">
					<div class="col-4">
						<p class="copy">© 2020-2026 Формула букета. Все права защищены</p>
					</div>
					<div class="col-6">
						<ul class="policy">
							<li><a href="#" class="und">Согласие на обработку ПД</a></li>
							<li><a href="#" class="und">Политика конфиденциальности</a></li>
							<li><a href="#" class="und">Публичная оферта</a></li>
						</ul>
					</div>
					<div class="col-2">
						<ul class="madeby">
							<li><a href="#" class="und">Продвижение сайта</a></li>
						</ul>
					</div>
				</div>
				<div class="jur-info">
					<p>ИП Фарманова Елена Фармановна · ОГРНИП 304781335100082 · ИНН 781300155110 · 197374, Санкт-Петербург, ул. Савушкина, д. 133, корп. 1 · Правила продажи товаров</p>
					<p>Персональные данные флористов, сотрудников и клиентов размещены на сайте с их согласия. Посетителям разрешено только ознакомление, копирование и дальнейшее использование запрещены.</p>
				</div>
			</div>
		</div>
	</div>
</footer>

<div class="overlay"></div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="js/script.min.js"></script><script src="js/common.js"></script>

</body>
</html>