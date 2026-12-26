[简体中文](README.md) · [繁體中文](README.zh-TW.md) · [日本語](README.ja.md) · [English](README.en.md)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-dark.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-light.svg">
  <img alt="SnowLight · YukiRa (ユキラ) — WordPress theme" src="https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/snowlight-brand-light.svg" width="100%">
</picture>

SnowLight は、個人ブログやポートフォリオ向けのモダンな WordPress テーマです。パフォーマンス優先の設計と継続的に保守されたセキュリティを大切にしています。雪を思わせる淡いブルー、すりガラス調の質感、ゆとりのある読みやすいレイアウトに、外観や閲覧統計、AI 機能を必要に応じて組み合わせられます。

開発には Neon と Astra 6.3 による AI 支援を活用し、設計・テスト・保守は作者が担当しています。

![SnowLight テーマプレビュー](https://raw.githubusercontent.com/DazaiYuki/snowlight/main/docs/brand/site-preview.ja.png)

[プレビューを開く](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/site-preview.ja.png) · [プロモーション画像](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/snowlight-cover.png) · [全画面カバープレビュー](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/fullscreen-preview.ja.png) · [モバイル版全画面プレビュー](https://github.com/DazaiYuki/snowlight/blob/main/docs/brand/fullscreen-mobile.png)

> **1.2.9** · 正式リリース

## 主な機能

- **ヘッダーの柔軟な設定**：シネマティックカバーは全画面または画面の約6割の高さで表示できます。背景と画像を共有して、明るさや質感を変えられます。ドット、水平走査線、方眼、斜めストライプ、周辺減光も選べます。エディトリアルの左右分割レイアウトでは背景色を個別指定でき、文字やボタンのコントラストが自動調整されます。
- **落ち着いた配色**：雪光ブルー、森林グリーン、霞桜ピンク、夕暮れバイオレット、暖杏色、ニュートラルグレーの6種類と、カスタムアクセントカラー。すべてライト／ダークに対応し、初期設定は従来の雪光ブルーです。
- **レイアウトと外観**：画面幅に合わせて変化するカプセル型ナビゲーション、4種類のトップヘッダー（クラシック・シネマティック・エディトリアル・カルーセル）、任意で追加できるトップショーケース（作品集やサービス案内向けの複数カードセクション、初期状態は無効で追加 CSS/JS なし）、ライト／ダーク配色、壁紙、メディアライブラリのランダムギャラリー、PC・モバイル別の外部画像、全画面ヘッダーとサイト背景の同期、フッターのアイコンと内容のカスタマイズに対応。
- **閲覧とコメント**：投稿・カテゴリー・アーカイブ・作成者ページ・リンク集の標準機能に対応し、番号ページ送りと非同期読み込みを備えています。自動目次、画像ライトボックス、入れ子コメント（アバター・端末情報の個別切替）も利用できます。
- **アバターと静的 CDN（オプション）**：既存のアバタープラグインを優先し、未導入の場合はプロフィール画面でメディアライブラリから画像を選んで正方形に切り抜けます（元画像は変更しません）。WordPress 標準アバターは既存のプラグイン設定に従います。静的アセット CDN（正式版タグ固定の jsDelivr またはカスタム HTTPS プレフィックス）も初期状態で無効で、SHA-256 検証済みの非クリティカルな拡張ファイルのみを SRI と自サイトフォールバック付きで配信します。初期描画の主要ファイルは常に自サイトに留まります。
- **WordPress 標準との連携**：専用のテーマ設定画面を備えつつ、サイト基本情報・メニュー・メディアライブラリは WordPress 標準機能をそのまま使います。
- **閲覧統計（オプション）**：重複を除いたサイト内カウント（1ブラウザ・1記事につき1日1回まで、滞在時間を任意で設定し、累積閲覧数は WordPress の投稿カスタムフィールドに保存）、Google Analytics 4、または両方の併用が可能です（外部計測は訪問者の同意が前提です）。
- **AI 機能（オプション）**：記事要約と用語注釈に対応。共通のプロバイダー設定（カスタム OpenAI Chat 互換エンドポイントを含む）と、保存済み設定のみを対象とした手動 API 接続テストを備えています。要約と注釈はプロンプトと記事ごとの生成モードを個別に設定でき、バックグラウンドの非同期生成・キャッシュ、一括管理、手動編集に対応。記事保存を妨げず、用語集は1ページ6件のプログレッシブエンハンスメントで表示します。訪問者からモデルへ直接通信せず、API キーはサーバー側で暗号化保存するか `wp-config.php` で指定します。
- **軽量設計**：ページに応じた CSS/JS の読み込み、システム標準フォント、レスポンシブ画像・遅延読み込みを採用。外部フォントやフロントエンドフレームワークは不要で、ページキャッシュプラグインなしでも軽快に動作します。OS の視覚効果を減らす設定にも対応します。
- **セキュリティとプライバシー**：閲覧統計と AI の自動生成は初期状態で無効。管理操作では権限と nonce を確認し、AI 通信は制限されたサーバー側の HTTPS 接続で行い、セキュリティ境界を継続的に保守しています。検証範囲と結果は[利用ガイド](docs/usage.md)をご覧ください。
- **多言語 UI**：簡体字中国語、繁体字中国語、英語、日本語のインターフェースを収録しています。

## 導入手順

正式版は WordPress の更新画面に表示されます。「外観 → SnowLight → 更新設定」で GitHub の更新確認を切り替えられ、インストールと自動更新の設定は WordPress が管理します。

1. [Releases](https://github.com/DazaiYuki/snowlight/releases/tag/v1.2.9) から `snowlight-php83-v1.2.9.zip` をダウンロードし、WordPress の「外観 → テーマ → 新規追加 → テーマのアップロード」でインストールします。
2. 管理画面の「外観 → テーマ」で SnowLight を有効化します。
3. 「外観 → SnowLight」からトップ表示、フッターの内容、各種オプション機能を設定し、メニューやサイト基本情報、メディアは WordPress 標準画面で管理します。

動作要件：WordPress 6.0+ / PHP 8.3+（最新のパッチ適用済み PHP 8.4 または 8.5 を推奨）。現在のフルテスト対象は WordPress 7.2 / PHP 8.4 のみです。 1.2.7 以前から更新する際は、バックアップを取り、PHP のバージョンを確認してから新しい ZIP を手動でアップロードしてください。

開発時は `npm ci`、`npm run build`、`npm run check` を利用できます。WordPress への通常デプロイに Node.js は不要です。

詳しい設定やビルド手順、互換性の目安は [ドキュメント](docs/usage.md) をご覧ください。

## ライセンスと謝辞

GNU General Public License v2 or later（[GPL-2.0-or-later](LICENSE)）。

Sakurairo のコントリビューターとコミュニティの皆さまに感謝します。
