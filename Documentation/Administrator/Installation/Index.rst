.. ==================================================
.. FOR YOUR INFORMATION
.. --------------------------------------------------
.. -*- coding: utf-8 -*- with BOM.

.. include:: ../../Includes.txt
.. include:: ../Images.txt

.. _admin-installation:

Installation
------------

To install the extension, perform the following steps:

#. Download and install the extension via Extension Manager or Composer
#. Include the TypoScript from the extension! This is shown in the screenshot below.
#. Make some initial configurations, see :ref:`c_configuration`.
#. Run the Scheduler Task to evaluate all pages initially, see :ref:`scheduler-tasks`.
#. Take a look to :ref:`admin-faq`.

.. image:: /_Images/Administrator/Screen3.png
   :width: 1010
   :alt: Extension settings

**!If you forgot to include the TypoScript, you will get an error if you open the page settings!**

.. _admin-ai-alt-text:

Optional: AI alt text suggestions
---------------------------------

The Files SEO module can suggest alt texts for images. This requires the extension
`b13/aim <https://github.com/b13/aim>`__ (API 0.5, starting at 0.5.1). Without it,
the module works as before and the suggestion button is not shown.

#. Install and activate ``b13/aim`` and a provider bridge extension.
#. Configure a **vision-capable** provider, model and API key **in AiM**. cs_seo has no provider settings of its own.
#. Flush the caches and rebuild the dependency injection container.
#. Allow backend users to use the Files SEO module. Non-admin users also need write access to the table
   ``sys_file_metadata`` and the field ``alternative``, as well as read and metadata edit permissions on the file.
   Provider and capability permissions, budgets and rate limits are managed in AiM.

Behavior and limits:

- Only the selected image is sent to the provider (base64 via AiM, no public URL, no other metadata or records).
  Make sure your privacy settings allow this.
- Supported originals (JPEG, PNG, WebP, GIF) up to 4 MiB are sent unchanged. Larger images are scaled to a PNG
  of at most 1600 x 1600 pixels. If scaling fails, the original is used up to 10 MiB. Other cases are rejected.
- Exactly five distinct plain text suggestions in the language of the backend user, each at most 125 characters
  including spaces. Invalid answers are rejected, not truncated or automatically requested again.
- The feature is only available in the live workspace.
- SEO titles and descriptions are not part of this feature.
